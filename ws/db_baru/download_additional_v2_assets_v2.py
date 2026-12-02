#!/usr/bin/env python3
"""
OmniShelf Additional V2 Assets Downloader (4,000 Items) - Robust Non-Overwrite Edition
======================================================================================
Downloads official posters and 16:9 banners for all 4,000 items in:
  - omnishelf_additional_v2_local.sql
  - omnishelf_additional_v2_external.sql

SAFE NON-OVERWRITE MODE (DEFAULT):
  - File poster/banner yang sudah ada dan valid TIDAK PERNAH ditimpa (otomatis di-skip).
  - URL CDN yang sudah berhasil di-resolve di `omnishelf_additional_v2_external.sql`
    TIDAK ditimpa (hanya URL `placehold.co` / kosong yang diperbarui).
  - Setiap kandidat URL diuji & divalidasi langsung saat unduhan; jika 404/terlalu kecil/kosong,
    script otomatis lanjut ke kandidat dan API fallback berikutnya tanpa berhenti di tengah jalan.

Prompts for TMDB API Key FIRST at startup (or reads --tmdb-api-key / TMDB_API_KEY).
Includes 5 distinct API / fallback sources per category:

  [MOVIE - 5 Sources]
    1. TMDB API (api.themoviedb.org/3/search/movie) - poster w500 + native 16:9 backdrop w1280
    2. Apple iTunes Movie Search API (itunes.apple.com/search?entity=movie)
    3. Jikan / MyAnimeList API (api.jikan.moe/v4/anime)
    4. Internet Archive Advanced Search API (archive.org/advancedsearch.php)
    5. Wikipedia MediaWiki API (pilicense=any, en & id)

  [BOOK - 5 Sources]
    1. Open Library Covers by ISBN (covers.openlibrary.org/b/isbn/{isbn}-L.jpg?default=false)
    2. Open Library Search API (openlibrary.org/search.json -> verified cover_i)
    3. Google Books API (www.googleapis.com/books/v1/volumes)
    4. Apple iTunes Ebook Search API (itunes.apple.com/search?entity=ebook, US & ID)
    5. Wikipedia MediaWiki API (pilicense=any, en & id) + Internet Archive

  [MUSIC - 5 Sources]
    1. Deezer Search API (api.deezer.com/search -> cover_xl / cover_big)
    2. Apple iTunes Song Search API (itunes.apple.com/search?entity=song)
    3. MusicBrainz + Cover Art Archive (musicbrainz.org + coverartarchive.org)
    4. TheAudioDB Free Public API (www.theaudiodb.com/api/v1/json/2/searchtrack.php)
    5. Wikipedia MediaWiki API (pilicense=any, en & id)

  [GAME - 5 Sources]
    1. Steam Store Search API + Steam Akamai CDN (store.steampowered.com/api/storesearch/)
    2. CheapShark Game Search API (www.cheapshark.com/api/1.0/games -> upgraded Steam CDN)
    3. GOG Catalog API (embed.gog.com/games/ajax/filtered?mediaType=game)
    4. Wikipedia MediaWiki API (pilicense=any — official fair-use console/PC box art!)
    5. Wikidata / Wikimedia Commons + Apple App Store & Internet Archive fallback

Usage:
  # Lanjutkan unduhan hanya untuk file yang belum ada (TIDAK menimpa file yang sudah OK):
  python3 download_additional_v2_assets.py

  # Atau fokus ulangi item yang gagal dari laporan sebelumnya:
  python3 download_additional_v2_assets.py --retry-report download_additional_v2_report.json
"""

from __future__ import annotations

import argparse
import concurrent.futures
import json
import os
import re
import ssl
import sys
import threading
import time
import urllib.error
import urllib.parse
import urllib.request
from dataclasses import dataclass
from io import BytesIO
from pathlib import Path
from typing import Dict, Iterator, List, Optional, Set, Tuple

try:
    from PIL import Image, ImageFilter, ImageOps, ImageStat  # type: ignore

    HAS_PIL = True
except ImportError:
    HAS_PIL = False

BROWSER_USER_AGENT = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) "
    "AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36"
)

# Wikimedia / Wikipedia blocks browser-spoofed User-Agents with HTTP 403.
# A clean descriptive User-Agent complies with Wikimedia API & image policy.
WIKIMEDIA_USER_AGENT = (
    "OmniShelfAssetDownloader/3.1 (https://omnishelf.local; contact@omnishelf.local) Python-urllib/3"
)

SSL_CONTEXT = ssl.create_default_context()
API_LOCK = threading.Lock()
LAST_API_CALL: Dict[str, float] = {}

API_SOURCES_SUMMARY = {
    "movie": [
        "1. TMDB API (api.themoviedb.org/3/search/movie)",
        "2. Apple iTunes Movie Search (itunes.apple.com/search?entity=movie)",
        "3. Jikan / MyAnimeList API (api.jikan.moe/v4/anime)",
        "4. Internet Archive API (archive.org/advancedsearch.php)",
        "5. Wikipedia MediaWiki API (pilicense=any, en & id)",
    ],
    "book": [
        "1. Open Library ISBN Covers (covers.openlibrary.org/b/isbn/)",
        "2. Open Library Search API (openlibrary.org/search.json)",
        "3. Google Books API (www.googleapis.com/books/v1/volumes)",
        "4. Apple iTunes Ebook Search (itunes.apple.com/search?entity=ebook, US & ID)",
        "5. Wikipedia MediaWiki API (pilicense=any, en & id)",
    ],
    "music": [
        "1. Deezer Search API (api.deezer.com/search)",
        "2. Apple iTunes Song Search (itunes.apple.com/search?entity=song)",
        "3. MusicBrainz + Cover Art Archive (musicbrainz.org + coverartarchive.org)",
        "4. TheAudioDB Public API (www.theaudiodb.com/api/v1/json/2/)",
        "5. Wikipedia MediaWiki API (pilicense=any, en & id)",
    ],
    "game": [
        "1. Steam Store Search + Akamai CDN (store.steampowered.com/api/storesearch/)",
        "2. CheapShark Game Search API (www.cheapshark.com/api/1.0/games)",
        "3. GOG Catalog API (embed.gog.com/games/ajax/filtered)",
        "4. Wikipedia MediaWiki API (pilicense=any — console & PC box art)",
        "5. Wikidata / Wikimedia Commons + App Store & Internet Archive",
    ],
}


@dataclass
class MediaItem:
    index: int
    title: str
    media_type: str
    creator: str
    release_year: int
    metadata: dict
    local_poster_path: str
    local_banner_path: str
    external_poster_url: str
    external_banner_url: str


def sql_escape(val: str) -> str:
    return val.replace("\\", "\\\\").replace("'", "''")


def clean_search_title(title: str) -> str:
    t = re.sub(r"\s*\([^)]*\)\s*", " ", title).strip()
    return re.sub(r"\s+", " ", t)


def short_search_title(title: str) -> str:
    t = clean_search_title(title)
    if ":" in t:
        t = t.split(":", 1)[0].strip()
    return t


def parse_sql_tuple_line(line: str) -> Optional[List[str]]:
    s = line.strip()
    if not s.startswith("("):
        return None
    if s.endswith("),") or s.endswith(");"):
        s = s[1:-2]
    elif s.endswith(")"):
        s = s[1:-1]
    else:
        return None

    fields: List[str] = []
    buf: List[str] = []
    in_quote = False
    i = 0
    n = len(s)
    while i < n:
        ch = s[i]
        if in_quote:
            if ch == "\\" and i + 1 < n:
                nxt = s[i + 1]
                if nxt in ("'", '"', "\\"):
                    buf.append(nxt)
                    i += 2
                    continue
                buf.append(ch)
                i += 1
                continue
            if ch == "'":
                if i + 1 < n and s[i + 1] == "'":
                    buf.append("'")
                    i += 2
                    continue
                in_quote = False
                i += 1
                continue
            buf.append(ch)
            i += 1
        else:
            if ch == "'":
                in_quote = True
                i += 1
            elif ch == ",":
                fields.append("".join(buf).strip())
                buf = []
                i += 1
            else:
                buf.append(ch)
                i += 1
    fields.append("".join(buf).strip())
    return fields


def parse_media_items_sql(sql_path: Path) -> List[List[str]]:
    rows: List[List[str]] = []
    in_media_insert = False
    with sql_path.open("r", encoding="utf-8") as f:
        for raw_line in f:
            stripped = raw_line.strip()
            if stripped.upper().startswith("INSERT INTO MEDIA_ITEMS"):
                in_media_insert = True
                continue
            if in_media_insert:
                if not stripped:
                    in_media_insert = False
                    continue
                if stripped.startswith("("):
                    fields = parse_sql_tuple_line(stripped)
                    if fields and len(fields) == 11:
                        rows.append(fields)
                    if stripped.endswith(");"):
                        in_media_insert = False
                else:
                    in_media_insert = False
    return rows


def load_items(local_sql: Path, external_sql: Optional[Path]) -> List[MediaItem]:
    local_rows = parse_media_items_sql(local_sql)
    ext_map: Dict[Tuple[str, str], Tuple[str, str]] = {}
    if external_sql and external_sql.exists():
        for r in parse_media_items_sql(external_sql):
            ext_map[(r[0], r[1])] = (r[6], r[7])

    items: List[MediaItem] = []
    for idx, r in enumerate(local_rows, start=1):
        title, mtype, creator, year_s, meta_s, _desc, l_poster, l_banner = (
            r[0],
            r[1],
            r[2],
            r[3],
            r[4],
            r[5],
            r[6],
            r[7],
        )
        try:
            meta = json.loads(meta_s)
        except Exception:
            meta = {}
        e_poster, e_banner = ext_map.get((title, mtype), ("", ""))
        items.append(
            MediaItem(
                index=idx,
                title=title,
                media_type=mtype,
                creator=creator,
                release_year=int(year_s) if year_s.isdigit() else 2000,
                metadata=meta,
                local_poster_path=l_poster,
                local_banner_path=l_banner,
                external_poster_url=e_poster,
                external_banner_url=e_banner,
            )
        )
    return items


# ---------------------------------------------------------------------------
# HTTP & Image Validation Helpers
# ---------------------------------------------------------------------------
def throttle(host_key: str, min_interval: float) -> None:
    with API_LOCK:
        now = time.monotonic()
        last = LAST_API_CALL.get(host_key, 0.0)
        wait = min_interval - (now - last)
        if wait > 0:
            time.sleep(wait)
        LAST_API_CALL[host_key] = time.monotonic()


def choose_user_agent(url: str) -> str:
    lower = url.lower()
    if any(d in lower for d in ("wikipedia.org", "wikimedia.org", "wikidata.org", "musicbrainz.org")):
        return WIKIMEDIA_USER_AGENT
    return BROWSER_USER_AGENT


def http_get_bytes(
    url: str,
    timeout: float = 15.0,
    headers: Optional[Dict[str, str]] = None,
    retries: int = 2,
) -> Optional[bytes]:
    req_headers = {"User-Agent": choose_user_agent(url), "Accept": "*/*"}
    if headers:
        req_headers.update(headers)
    if "wikimedia.org" in url.lower():
        throttle("wikimedia_img", 0.12)
    for attempt in range(retries + 1):
        try:
            req = urllib.request.Request(url, headers=req_headers)
            with urllib.request.urlopen(req, timeout=timeout, context=SSL_CONTEXT) as resp:
                if resp.status == 200:
                    return resp.read()
        except urllib.error.HTTPError as e:
            if e.code in (404, 400, 401, 403, 410):
                return None
            if e.code == 429 and attempt < retries:
                time.sleep(1.5 * (attempt + 1))
                continue
        except Exception:
            if attempt < retries:
                time.sleep(0.6 * (attempt + 1))
                continue
    return None


def http_get_json(
    url: str,
    host_key: str = "generic",
    min_interval: float = 0.15,
    timeout: float = 15.0,
    headers: Optional[Dict[str, str]] = None,
) -> Optional[dict]:
    throttle(host_key, min_interval)
    raw = http_get_bytes(url, timeout=timeout, headers=headers)
    if not raw:
        return None
    try:
        return json.loads(raw.decode("utf-8", errors="ignore"))
    except Exception:
        return None


def is_valid_image_bytes(data: Optional[bytes], min_bytes: int = 2200) -> bool:
    if not data or len(data) < min_bytes:
        return False
    magic_ok = (
        data.startswith(b"\xff\xd8\xff")
        or data.startswith(b"\x89PNG\r\n\x1a\n")
        or (data.startswith(b"RIFF") and data[8:12] == b"WEBP")
        or data.startswith(b"GIF87a")
        or data.startswith(b"GIF89a")
    )
    if not magic_ok:
        return False
    if HAS_PIL:
        try:
            with Image.open(BytesIO(data)) as im:
                w, h = im.size
                if w < 100 or h < 100:
                    return False
                rgb = im.convert("RGB")
                stat = ImageStat.Stat(rgb)
                if max(stat.stddev) < 4.5:
                    return False
        except Exception:
            return False
    return True


def is_valid_existing_file(path: Path) -> bool:
    if not path.exists():
        return False
    try:
        return is_valid_image_bytes(path.read_bytes())
    except Exception:
        return False


def save_as_jpeg(data: bytes, target_path: Path) -> bool:
    target_path.parent.mkdir(parents=True, exist_ok=True)
    if HAS_PIL:
        try:
            with Image.open(BytesIO(data)) as im:
                rgb = im.convert("RGB")
                rgb.save(target_path, format="JPEG", quality=90, optimize=True)
            return True
        except Exception:
            pass
    if data.startswith(b"\xff\xd8\xff"):
        target_path.write_bytes(data)
        return True
    return False


def generate_16x9_banner_from_poster(poster_bytes: bytes, target_path: Path) -> bool:
    target_path.parent.mkdir(parents=True, exist_ok=True)
    if not HAS_PIL:
        return save_as_jpeg(poster_bytes, target_path)
    try:
        with Image.open(BytesIO(poster_bytes)) as im:
            src = im.convert("RGB")
            w, h = src.size
            if w / max(h, 1) >= 1.45:
                banner = ImageOps.fit(src, (1600, 900), method=Image.Resampling.LANCZOS)
            else:
                bg = ImageOps.fit(src, (1600, 900), method=Image.Resampling.LANCZOS)
                bg = bg.filter(ImageFilter.GaussianBlur(radius=28))
                dark = Image.new("RGB", (1600, 900), (12, 16, 28))
                bg = Image.blend(bg, dark, alpha=0.38)
                fg = src.copy()
                fg.thumbnail((1100, 820), Image.Resampling.LANCZOS)
                fx = (1600 - fg.width) // 2
                fy = (900 - fg.height) // 2
                bg.paste(fg, (fx, fy))
                banner = bg
            banner.save(target_path, format="JPEG", quality=88, optimize=True)
        return True
    except Exception:
        return False


def make_weserv_banner_url(poster_url: str) -> str:
    enc = urllib.parse.quote(poster_url, safe="")
    return f"https://images.weserv.nl/?url={enc}&w=1600&h=900&fit=cover&output=jpg&q=88"


def build_tmdb_headers_and_param(tmdb_key: str) -> Tuple[Dict[str, str], str]:
    key = tmdb_key.strip()
    if not key:
        return {}, ""
    if key.startswith("eyJ") or len(key) > 45:
        return {"Authorization": f"Bearer {key}"}, ""
    return {}, f"&api_key={urllib.parse.quote(key)}"


def validate_tmdb_api_key(tmdb_key: str) -> bool:
    if not tmdb_key:
        return False
    headers, param = build_tmdb_headers_and_param(tmdb_key)
    q = f"?{param[1:]}" if param else ""
    data = http_get_json(
        f"https://api.themoviedb.org/3/configuration{q}",
        host_key="tmdb",
        min_interval=0.1,
        timeout=10.0,
        headers=headers,
    )
    return bool(data and "images" in data)


# ---------------------------------------------------------------------------
# Enhanced Wikipedia (pilicense=any!) & Wikidata Helpers
# ---------------------------------------------------------------------------
def _mediawiki_pageimages(lang: str, titles: List[str]) -> List[str]:
    """Query MediaWiki Action API with pilicense=any to unlock fair-use game box art & book covers."""
    if not titles:
        return []
    joined = "|".join(titles[:5])
    url = (
        f"https://{lang}.wikipedia.org/w/api.php?action=query"
        f"&titles={urllib.parse.quote(joined)}"
        "&prop=pageimages&pilicense=any&piprop=original|thumbnail&pithumbsize=800"
        "&redirects=1&format=json"
    )
    data = http_get_json(url, host_key=f"wiki_{lang}", min_interval=0.14)
    pages = ((data or {}).get("query") or {}).get("pages") or {}
    found: List[str] = []
    for p in pages.values():
        if not isinstance(p, dict) or "missing" in p:
            continue
        for key in ("original", "thumbnail"):
            src = (p.get(key) or {}).get("source")
            if src and not src.lower().endswith(".svg") and src not in found:
                found.append(src)
    return found


def iter_wikipedia_images(
    query: str,
    suffix_hints: List[str],
    langs: Tuple[str, ...] = ("en", "id"),
) -> Iterator[str]:
    seen: Set[str] = set()
    for lang in langs:
        direct_titles = [query] + [f"{query} ({h})" for h in suffix_hints]
        for img in _mediawiki_pageimages(lang, direct_titles):
            if img not in seen:
                seen.add(img)
                yield img

        # Search API fallback for exact article titles (handles punctuation, accents, years)
        search_queries = [query] + ([f"{query} {suffix_hints[0]}"] if suffix_hints else [])
        for sq in search_queries:
            s_url = (
                f"https://{lang}.wikipedia.org/w/api.php?action=query&list=search"
                f"&srsearch={urllib.parse.quote_plus(sq)}&srlimit=4&format=json"
            )
            res = http_get_json(s_url, host_key=f"wiki_{lang}", min_interval=0.14)
            hits = ((res or {}).get("query") or {}).get("search") or []
            page_titles = [h["title"] for h in hits if h.get("title")]
            if page_titles:
                for img in _mediawiki_pageimages(lang, page_titles):
                    if img not in seen:
                        seen.add(img)
                        yield img


def iter_wikidata_images(query: str) -> Iterator[str]:
    url = (
        "https://www.wikidata.org/w/api.php?action=wbsearchentities"
        f"&search={urllib.parse.quote_plus(query)}&language=en&limit=4&format=json"
    )
    data = http_get_json(url, host_key="wikidata", min_interval=0.18)
    for ent in ((data or {}).get("search") or [])[:3]:
        qid = ent.get("id")
        if not qid:
            continue
        ent_url = (
            f"https://www.wikidata.org/w/api.php?action=wbgetclaims"
            f"&entity={qid}&property=P18&format=json"
        )
        claims = http_get_json(ent_url, host_key="wikidata", min_interval=0.18)
        p18 = ((claims or {}).get("claims") or {}).get("P18") or []
        if p18:
            fname = p18[0].get("mainsnak", {}).get("datavalue", {}).get("value")
            if fname and not str(fname).lower().endswith(".svg"):
                fn_q = urllib.parse.quote(str(fname).replace(" ", "_"))
                yield f"https://commons.wikimedia.org/wiki/Special:FilePath/{fn_q}?width=800"


# ---------------------------------------------------------------------------
# CATEGORY 1: MOVIE (5 API Sources — yields verified candidates)
# ---------------------------------------------------------------------------
def iter_movie_candidates(item: MediaItem, tmdb_key: str) -> Iterator[Tuple[str, Optional[str], str]]:
    title = clean_search_title(item.title)
    short_t = short_search_title(item.title)
    year = item.release_year

    # 1. TMDB API
    if tmdb_key:
        headers, param = build_tmdb_headers_and_param(tmdb_key)
        for q_title, use_year in ((title, True), (title, False), (short_t, False)):
            y_param = f"&year={year}" if use_year else ""
            url = (
                f"https://api.themoviedb.org/3/search/movie"
                f"?query={urllib.parse.quote_plus(q_title)}{y_param}{param}"
            )
            data = http_get_json(url, host_key="tmdb", min_interval=0.08, headers=headers)
            for r in ((data or {}).get("results") or [])[:3]:
                pp = r.get("poster_path")
                bp = r.get("backdrop_path")
                if pp:
                    yield (
                        f"https://image.tmdb.org/t/p/w500{pp}",
                        f"https://image.tmdb.org/t/p/w1280{bp}" if bp else None,
                        "1:tmdb",
                    )

    # 2. Apple iTunes Movie Search API
    for q_title in (f"{title} {year}", title, short_t):
        url = f"https://itunes.apple.com/search?term={urllib.parse.quote_plus(q_title)}&entity=movie&limit=5"
        data = http_get_json(url, host_key="itunes", min_interval=0.22)
        for r in (data or {}).get("results") or []:
            art = r.get("artworkUrl100")
            if art:
                yield re.sub(r"\d+x\d+bb\.(jpg|png)", "1000x1000bb.jpg", art), None, "2:itunes_movie"

    # 3. Jikan / MyAnimeList API
    url = f"https://api.jikan.moe/v4/anime?q={urllib.parse.quote_plus(title)}&type=movie&limit=3"
    data = http_get_json(url, host_key="jikan", min_interval=0.45)
    for r in (data or {}).get("data") or []:
        img = ((r.get("images") or {}).get("jpg") or {}).get("large_image_url")
        if img:
            yield img, None, "3:jikan_mal"

    # 4. Internet Archive API
    ia_q = urllib.parse.quote_plus(f'title:("{title}") AND mediatype:(movies OR image)')
    ia_url = f"https://archive.org/advancedsearch.php?q={ia_q}&fl[]=identifier&rows=3&output=json"
    data = http_get_json(ia_url, host_key="archive", min_interval=0.3)
    for doc in ((data or {}).get("response") or {}).get("docs") or []:
        ident = doc.get("identifier")
        if ident:
            yield f"https://archive.org/services/img/{urllib.parse.quote(ident)}", None, "4:internet_archive"

    # 5. Wikipedia MediaWiki API (pilicense=any)
    for img in iter_wikipedia_images(title, [f"{year} film", "film"]):
        yield img, None, "5:wikipedia"


# ---------------------------------------------------------------------------
# CATEGORY 2: BOOK (5 API Sources — yields verified candidates)
# ---------------------------------------------------------------------------
def iter_book_candidates(item: MediaItem) -> Iterator[Tuple[str, Optional[str], str]]:
    title = clean_search_title(item.title)
    short_t = short_search_title(item.title)
    author = item.creator.split(",")[0].strip()
    isbn = str(item.metadata.get("isbn") or "").strip()

    # 1. Open Library ISBN Cover
    if isbn:
        yield f"https://covers.openlibrary.org/b/isbn/{isbn}-L.jpg?default=false", None, "1:openlibrary_isbn"

    # 2. Open Library Search API (try multiple cover_i values — no dead-end early return!)
    seen_covers: Set[int] = set()
    for q in (f"{title} {author}", title, short_t):
        url = f"https://openlibrary.org/search.json?q={urllib.parse.quote_plus(q)}&limit=6&fields=title,cover_i"
        data = http_get_json(url, host_key="openlibrary", min_interval=0.22)
        for doc in (data or {}).get("docs") or []:
            cover_i = doc.get("cover_i")
            if cover_i and cover_i not in seen_covers:
                seen_covers.add(cover_i)
                yield f"https://covers.openlibrary.org/b/id/{cover_i}-L.jpg?default=false", None, "2:openlibrary_search"

    # 3. Google Books API (supports international & Indonesian books)
    for q in (f"{title} {author}", f"intitle:{title}", title, short_t):
        url = f"https://www.googleapis.com/books/v1/volumes?q={urllib.parse.quote_plus(q)}&maxResults=5"
        data = http_get_json(url, host_key="gbooks", min_interval=0.3)
        for vol in (data or {}).get("items") or []:
            links = (vol.get("volumeInfo") or {}).get("imageLinks") or {}
            thumb = (
                links.get("extraLarge")
                or links.get("large")
                or links.get("medium")
                or links.get("thumbnail")
                or links.get("smallThumbnail")
            )
            if thumb:
                thumb = thumb.replace("http://", "https://").replace("&edge=curl", "")
                thumb = re.sub(r"zoom=\d+", "zoom=2", thumb)
                yield thumb, None, "3:google_books"

    # 4. Apple iTunes Ebook Search API (US & ID storefronts)
    for country in ("US", "ID"):
        for q in (f"{title} {author}", title):
            url = (
                f"https://itunes.apple.com/search?term={urllib.parse.quote_plus(q)}"
                f"&entity=ebook&country={country}&limit=5"
            )
            data = http_get_json(url, host_key="itunes", min_interval=0.22)
            for r in (data or {}).get("results") or []:
                art = r.get("artworkUrl100")
                if art:
                    yield re.sub(r"\d+x\d+bb\.(jpg|png)", "1000x1000bb.jpg", art), None, "4:itunes_ebook"

    # 5. Wikipedia MediaWiki API (pilicense=any, both en & id for Indonesian novels!)
    for img in iter_wikipedia_images(title, ["novel", "book", "manga"], langs=("en", "id")):
        yield img, None, "5:wikipedia"
    if short_t != title:
        for img in iter_wikipedia_images(short_t, ["novel", "book"], langs=("en", "id")):
            yield img, None, "5:wikipedia"

    # Bonus Internet Archive Texts fallback
    ia_q = urllib.parse.quote_plus(f'title:("{title}") AND mediatype:texts')
    ia_url = f"https://archive.org/advancedsearch.php?q={ia_q}&fl[]=identifier&rows=3&output=json"
    data = http_get_json(ia_url, host_key="archive", min_interval=0.3)
    for doc in ((data or {}).get("response") or {}).get("docs") or []:
        ident = doc.get("identifier")
        if ident:
            yield f"https://archive.org/services/img/{urllib.parse.quote(ident)}", None, "5:archive_book"


# ---------------------------------------------------------------------------
# CATEGORY 3: MUSIC (5 API Sources — yields verified candidates)
# ---------------------------------------------------------------------------
def iter_music_candidates(item: MediaItem) -> Iterator[Tuple[str, Optional[str], str]]:
    title = clean_search_title(item.title)
    artist = item.creator.split(",")[0].strip()

    # 1. Deezer Search API
    for q in (f'artist:"{artist}" track:"{title}"', f"{artist} {title}", title):
        url = f"https://api.deezer.com/search?q={urllib.parse.quote_plus(q)}&limit=5"
        data = http_get_json(url, host_key="deezer", min_interval=0.16)
        for r in (data or {}).get("data") or []:
            alb = r.get("album") or {}
            cov = alb.get("cover_xl") or alb.get("cover_big") or alb.get("cover_medium")
            if cov:
                yield cov, None, "1:deezer"

    # 2. Apple iTunes Song Search API
    for q in (f"{artist} {title}", title):
        url = f"https://itunes.apple.com/search?term={urllib.parse.quote_plus(q)}&entity=song&limit=5"
        data = http_get_json(url, host_key="itunes", min_interval=0.22)
        for r in (data or {}).get("results") or []:
            art = r.get("artworkUrl100")
            if art:
                yield re.sub(r"\d+x\d+bb\.(jpg|png)", "1000x1000bb.jpg", art), None, "2:itunes_song"

    # 3. MusicBrainz + Cover Art Archive
    mb_q = urllib.parse.quote_plus(f'recording:"{title}" AND artist:"{artist}"')
    mb_url = f"https://musicbrainz.org/ws/2/recording/?query={mb_q}&limit=3&fmt=json"
    mb_data = http_get_json(mb_url, host_key="musicbrainz", min_interval=1.05)
    for rec in (mb_data or {}).get("recordings") or []:
        for rel in (rec.get("releases") or [])[:2]:
            mbid = rel.get("id")
            if mbid:
                yield f"https://coverartarchive.org/release/{mbid}/front-500", None, "3:musicbrainz_caa"

    # 4. TheAudioDB Public API
    adb_url = (
        "https://www.theaudiodb.com/api/v1/json/2/searchtrack.php?"
        f"s={urllib.parse.quote_plus(artist)}&t={urllib.parse.quote_plus(title)}"
    )
    adb_data = http_get_json(adb_url, host_key="theaudiodb", min_interval=0.35)
    for tr in (adb_data or {}).get("track") or []:
        thumb = tr.get("strTrackThumb")
        if thumb:
            yield thumb, None, "4:theaudiodb"

    # 5. Wikipedia MediaWiki API
    for img in iter_wikipedia_images(title, [f"{artist} song", "song"]):
        yield img, None, "5:wikipedia"


# ---------------------------------------------------------------------------
# CATEGORY 4: GAME (5 API Sources — upgraded Steam/CheapShark + pilicense=any!)
# ---------------------------------------------------------------------------
def _steam_candidates_for_appid(appid: str, source_tag: str) -> Iterator[Tuple[str, Optional[str], str]]:
    banners = [
        f"https://cdn.akamai.steamstatic.com/steam/apps/{appid}/library_hero.jpg",
        f"https://cdn.akamai.steamstatic.com/steam/apps/{appid}/page_bg_generated_v6b.jpg",
        f"https://cdn.akamai.steamstatic.com/steam/apps/{appid}/header.jpg",
    ]
    posters = [
        f"https://cdn.akamai.steamstatic.com/steam/apps/{appid}/library_600x900_2x.jpg",
        f"https://cdn.akamai.steamstatic.com/steam/apps/{appid}/library_600x900.jpg",
        f"https://cdn.akamai.steamstatic.com/steam/apps/{appid}/capsule_616x353.jpg",
        f"https://cdn.akamai.steamstatic.com/steam/apps/{appid}/header.jpg",
    ]
    for p in posters:
        yield p, banners[0], source_tag


def iter_game_candidates(item: MediaItem) -> Iterator[Tuple[str, Optional[str], str]]:
    title = clean_search_title(item.title)
    short_t = short_search_title(item.title)
    seen_appids: Set[str] = set()

    # Check if external_url already has a Steam AppID
    ext_url = str(item.metadata.get("external_url") or "")
    m = re.search(r"/app/(\d+)", ext_url)
    if m:
        sid = m.group(1)
        seen_appids.add(sid)
        yield from _steam_candidates_for_appid(sid, "1:steam_cdn")

    # 1. Steam Store Search API + Steam Akamai CDN
    for q in (title, short_t):
        s_url = f"https://store.steampowered.com/api/storesearch/?term={urllib.parse.quote_plus(q)}&l=english&cc=US"
        data = http_get_json(s_url, host_key="steam", min_interval=0.22)
        for it in ((data or {}).get("items") or [])[:2]:
            sid = str(it.get("id") or "")
            if sid and sid not in seen_appids:
                seen_appids.add(sid)
                yield from _steam_candidates_for_appid(sid, "1:steam_cdn")

    # 2. CheapShark Game Search API (upgrade capsule_231x87 -> full Steam CDN AppID!)
    cs_url = f"https://www.cheapshark.com/api/1.0/games?title={urllib.parse.quote_plus(title)}&limit=5"
    cs_data = http_get_json(cs_url, host_key="cheapshark", min_interval=0.25)
    if isinstance(cs_data, list):
        for g in cs_data[:3]:
            sid = str(g.get("steamAppID") or "")
            thumb = str(g.get("thumb") or "")
            if not sid:
                m_t = re.search(r"/steam/apps/(\d+)/", thumb)
                if m_t:
                    sid = m_t.group(1)
            if sid and sid not in seen_appids:
                seen_appids.add(sid)
                yield from _steam_candidates_for_appid(sid, "2:cheapshark_steam")
            elif thumb and "capsule_231x87" not in thumb:
                yield thumb, None, "2:cheapshark"

    # 3. GOG Catalog API
    gog_url = f"https://embed.gog.com/games/ajax/filtered?mediaType=game&search={urllib.parse.quote_plus(title)}"
    gog_data = http_get_json(gog_url, host_key="gog", min_interval=0.25)
    for prod in ((gog_data or {}).get("products") or [])[:3]:
        img = prod.get("image")
        if img:
            base = img if img.startswith("http") else f"https:{img}"
            yield f"{base}_product_card_v2_mobile_slider_639.jpg", f"{base}_bg_crop_1680x655.jpg", "3:gog"

    # 4. Wikipedia MediaWiki API (pilicense=any — unlocks Nintendo, PlayStation, Xbox, Sega, Blizzard, Riot box art!)
    for img in iter_wikipedia_images(title, ["video game", f"{item.release_year} video game", "game"]):
        yield img, None, "4:wikipedia_boxart"
    if short_t != title:
        for img in iter_wikipedia_images(short_t, ["video game", "game"]):
            yield img, None, "4:wikipedia_boxart"

    # 5. Wikidata / Wikimedia Commons + Apple App Store & Internet Archive
    for img in iter_wikidata_images(f"{title} video game"):
        yield img, None, "5:wikidata"
    # Apple App Store / iTunes Software (great for mobile/cross-platform: Genshin, Arknights, Wuthering Waves, Hearthstone, etc.)
    ios_url = f"https://itunes.apple.com/search?term={urllib.parse.quote_plus(title)}&entity=software&limit=3"
    ios_data = http_get_json(ios_url, host_key="itunes", min_interval=0.22)
    for r in (ios_data or {}).get("results") or []:
        art = r.get("artworkUrl512") or r.get("artworkUrl100")
        if art:
            yield re.sub(r"\d+x\d+bb\.(jpg|png)", "1000x1000bb.jpg", art), None, "5:itunes_appstore"


# ---------------------------------------------------------------------------
# Worker: Download & Validate (STRICT NON-OVERWRITE BY DEFAULT)
# ---------------------------------------------------------------------------
def process_item(
    item: MediaItem,
    root_dir: Path,
    tmdb_key: str,
    overwrite: bool,
) -> dict:
    poster_path = root_dir / item.local_poster_path
    banner_path = root_dir / item.local_banner_path

    has_poster = (not overwrite) and is_valid_existing_file(poster_path)
    has_banner = (not overwrite) and is_valid_existing_file(banner_path)

    # STRICT NON-OVERWRITE: skip immediately if both valid files already exist!
    if has_poster and has_banner:
        return {
            "index": item.index,
            "title": item.title,
            "type": item.media_type,
            "status": "skipped",
            "source": "cached",
            "poster_url": item.external_poster_url,
            "banner_url": item.external_banner_url,
        }

    # If poster already exists and only banner is missing, generate banner locally without touching poster
    if has_poster and not has_banner:
        p_bytes = poster_path.read_bytes()
        if generate_16x9_banner_from_poster(p_bytes, banner_path):
            return {
                "index": item.index,
                "title": item.title,
                "type": item.media_type,
                "status": "ok",
                "missing": None,
                "source": "cached_poster_to_banner",
                "poster_url": item.external_poster_url,
                "banner_url": item.external_banner_url,
                "local_poster": item.local_poster_path,
                "local_banner": item.local_banner_path,
            }

    if item.media_type == "movie":
        candidates = iter_movie_candidates(item, tmdb_key)
    elif item.media_type == "book":
        candidates = iter_book_candidates(item)
    elif item.media_type == "music":
        candidates = iter_music_candidates(item)
    else:
        candidates = iter_game_candidates(item)

    poster_bytes: Optional[bytes] = None
    chosen_poster_url = ""
    chosen_banner_url = ""
    chosen_source = "none"
    tried_urls: Set[str] = set()

    for p_url, b_url, src in candidates:
        if not p_url or p_url in tried_urls:
            continue
        tried_urls.add(p_url)
        raw = http_get_bytes(p_url, timeout=16.0)
        if not is_valid_image_bytes(raw):
            continue

        # Valid poster found! Never overwrite if has_poster is already True
        if not has_poster:
            if save_as_jpeg(raw, poster_path):
                has_poster = True
        poster_bytes = raw
        chosen_poster_url = p_url
        chosen_source = src

        # Try native banner if provided and banner doesn't exist yet
        if not has_banner and b_url:
            b_raw = http_get_bytes(b_url, timeout=16.0)
            if is_valid_image_bytes(b_raw) and save_as_jpeg(b_raw, banner_path):
                has_banner = True
                chosen_banner_url = b_url
        break

    # Generate 16:9 banner from verified poster if native banner wasn't saved
    if not has_banner and poster_bytes:
        if generate_16x9_banner_from_poster(poster_bytes, banner_path):
            has_banner = True
            if chosen_poster_url:
                chosen_banner_url = make_weserv_banner_url(chosen_poster_url)

    if has_poster and has_banner:
        status = "ok"
    elif has_poster or has_banner:
        status = "partial_failed"
    else:
        status = "full_failed"

    return {
        "index": item.index,
        "title": item.title,
        "type": item.media_type,
        "status": status,
        "missing": None if status == "ok" else ("banner" if has_poster else ("poster" if has_banner else "both")),
        "source": chosen_source,
        "poster_url": chosen_poster_url,
        "banner_url": chosen_banner_url,
        "local_poster": item.local_poster_path,
        "local_banner": item.local_banner_path,
    }


def update_external_sql_urls(
    external_sql: Path,
    updates: Dict[Tuple[str, str], Tuple[str, str]],
    overwrite_existing_urls: bool = False,
) -> int:
    """Safely update only placeholder/empty URLs unless overwrite_existing_urls=True."""
    if not external_sql.exists() or not updates:
        return 0
    lines = external_sql.read_text(encoding="utf-8").splitlines()
    new_lines: List[str] = []
    changed = 0
    in_media = False
    for line in lines:
        stripped = line.strip()
        if stripped.upper().startswith("INSERT INTO MEDIA_ITEMS"):
            in_media = True
            new_lines.append(line)
            continue
        if in_media and stripped.startswith("("):
            fields = parse_sql_tuple_line(stripped)
            if fields and len(fields) == 11:
                key = (fields[0], fields[1])
                if key in updates:
                    new_p, new_b = updates[key]
                    old_p, old_b = fields[6], fields[7]
                    updated_line = line
                    can_update_p = overwrite_existing_urls or ("placehold.co" in old_p) or (not old_p)
                    can_update_b = overwrite_existing_urls or ("placehold.co" in old_b) or (not old_b)
                    if new_p and old_p and can_update_p:
                        updated_line = updated_line.replace(f"'{sql_escape(old_p)}'", f"'{sql_escape(new_p)}'", 1)
                    if new_b and old_b and can_update_b:
                        updated_line = updated_line.replace(f"'{sql_escape(old_b)}'", f"'{sql_escape(new_b)}'", 1)
                    if updated_line != line:
                        changed += 1
                    new_lines.append(updated_line)
                    if stripped.endswith(");"):
                        in_media = False
                    continue
            if stripped.endswith(");"):
                in_media = False
        new_lines.append(line)
    external_sql.write_text("\n".join(new_lines) + "\n", encoding="utf-8")
    return changed


def prompt_tmdb_api_key(cli_key: Optional[str]) -> str:
    if cli_key:
        return cli_key.strip()

    env_key = os.environ.get("TMDB_API_KEY", "").strip()
    print("=" * 74)
    print("  OmniShelf V2 Asset Downloader (4,000 Items | Safe Non-Overwrite Mode)")
    print("=" * 74)
    if not sys.stdin.isatty():
        return env_key

    if env_key:
        masked = f"{env_key[:4]}...{env_key[-4:]}" if len(env_key) >= 10 else "****"
        print(f"[INFO] Terdeteksi TMDB_API_KEY di environment: {masked}")
        ans = input(
            "Tekan Enter untuk pakai key tersebut, atau tempel TMDB API Key baru (ketik 'skip' untuk lewati): "
        ).strip()
        if ans.lower() == "skip":
            return ""
        return ans if ans else env_key

    print("[TMDB] Masukkan TMDB API Key Anda (v3 API Key atau v4 Bearer Token).")
    print("       Catatan: Jika semua 1.000 film sudah terunduh, Anda boleh langsung tekan Enter.")
    ans = input("Masukkan TMDB API Key (atau tekan Enter untuk lewati): ").strip()
    return ans


def main() -> None:
    parser = argparse.ArgumentParser(
        description="Download poster & 16:9 banner OmniShelf V2 tanpa menimpa file yang sudah valid."
    )
    parser.add_argument("--local-sql", default="omnishelf_additional_v2_local.sql")
    parser.add_argument("--external-sql", default="omnishelf_additional_v2_external.sql")
    parser.add_argument("--output-root", default=".", help="Root folder tempat omnishelf/assets/... dibuat")
    parser.add_argument("--tmdb-api-key", default=None, help="TMDB API Key (v3 atau v4 Bearer Token)")
    parser.add_argument("--workers", type=int, default=4, help="Jumlah thread paralel (default: 4)")
    parser.add_argument("--category", choices=["movie", "book", "music", "game"], default=None)
    parser.add_argument(
        "--retry-report",
        default=None,
        help="Opsional: path ke download_additional_v2_report.json untuk hanya memproses ulang item yang gagal",
    )
    parser.add_argument("--limit", type=int, default=0, help="Batasi jumlah item (0 = semua)")
    parser.add_argument("--overwrite", action="store_true", help="Paksa timpa file yang sudah ada (default: TIDAK menimpa)")
    parser.add_argument("--no-update-external-sql", action="store_true", help="Jangan update URL di SQL external")
    parser.add_argument("--report", default="download_additional_v2_report.json")
    args = parser.parse_args()

    # 1. Wajib minta TMDB API Key terlebih dahulu saat script dijalankan
    tmdb_key = prompt_tmdb_api_key(args.tmdb_api_key)
    if tmdb_key:
        print("[TMDB] Memverifikasi TMDB API Key...")
        if validate_tmdb_api_key(tmdb_key):
            print("[TMDB] OK! TMDB API Key valid dan aktif.\n")
        else:
            print("[TMDB] Peringatan: TMDB API Key tidak merespons valid. Fallback tetap aktif.\n")
    else:
        print("[TMDB] Dilewati (file film yang sudah ada tetap aman dan tidak ditimpa).\n")

    if not args.overwrite:
        print("[SAFE MODE] Mode anti-timpa AKTIF: semua file poster & banner yang sudah valid otomatis di-skip.\n")

    if not HAS_PIL:
        print("[INFO] Pillow belum terpasang (pip install Pillow) — disarankan install untuk validasi & banner 16:9.\n")

    local_sql = Path(args.local_sql)
    external_sql = Path(args.external_sql)
    if not local_sql.exists():
        print(f"[ERROR] File tidak ditemukan: {local_sql}")
        sys.exit(1)

    items = load_items(local_sql, external_sql)

    if args.retry_report:
        rep_path = Path(args.retry_report)
        if not rep_path.exists():
            print(f"[ERROR] File report tidak ditemukan: {rep_path}")
            sys.exit(1)
        rep_data = json.loads(rep_path.read_text(encoding="utf-8"))
        failed_indices = {
            int(x["index"])
            for x in (rep_data.get("full_failed") or []) + (rep_data.get("partial_failed") or [])
            if "index" in x
        }
        items = [it for it in items if it.index in failed_indices]
        print(f"[RETRY] Memuat {len(items):,} item gagal dari {rep_path}")

    if args.category:
        items = [it for it in items if it.media_type == args.category]
    if args.limit > 0:
        items = items[: args.limit]

    print(f"Memproses {len(items):,} item dengan {args.workers} worker...")
    root_dir = Path(args.output_root)

    results: List[dict] = []
    source_hits: Dict[str, int] = {}
    ok_cnt = skip_cnt = partial_cnt = full_cnt = 0

    with concurrent.futures.ThreadPoolExecutor(max_workers=max(1, args.workers)) as pool:
        futs = [pool.submit(process_item, it, root_dir, tmdb_key, args.overwrite) for it in items]
        for done_idx, fut in enumerate(concurrent.futures.as_completed(futs), start=1):
            res = fut.result()
            results.append(res)
            st = res["status"]
            src = res.get("source", "unknown")
            source_hits[src] = source_hits.get(src, 0) + 1
            if st == "ok":
                ok_cnt += 1
            elif st == "skipped":
                skip_cnt += 1
            elif st == "partial_failed":
                partial_cnt += 1
            else:
                full_cnt += 1
            if done_idx % 25 == 0 or done_idx == len(items):
                print(
                    f"  Progress {done_idx:4d}/{len(items)} | "
                    f"OK: {ok_cnt} | Skip: {skip_cnt} | Partial: {partial_cnt} | FullFail: {full_cnt}"
                )

    updated_rows = 0
    if not args.no_update_external_sql and external_sql.exists():
        updates = {
            (r["title"], r["type"]): (r["poster_url"], r["banner_url"])
            for r in results
            if r["status"] in ("ok", "partial_failed") and (r["poster_url"] or r["banner_url"])
        }
        updated_rows = update_external_sql_urls(external_sql, updates, overwrite_existing_urls=args.overwrite)
        print(f"\n[SQL] {updated_rows:,} baris URL baru diperbarui di {external_sql} (URL lama yang sudah valid tetap aman)")

    partial_failed = sorted([r for r in results if r["status"] == "partial_failed"], key=lambda x: x["index"])
    full_failed = sorted([r for r in results if r["status"] == "full_failed"], key=lambda x: x["index"])

    report = {
        "summary": {
            "total_processed": len(items),
            "ok": ok_cnt,
            "skipped": skip_cnt,
            "partial_failed_count": len(partial_failed),
            "full_failed_count": len(full_failed),
            "external_sql_rows_updated": updated_rows,
            "tmdb_api_key_provided": bool(tmdb_key),
            "overwrite_mode": bool(args.overwrite),
            "source_hits": dict(sorted(source_hits.items())),
        },
        "api_sources": API_SOURCES_SUMMARY,
        "partial_failed": partial_failed,
        "full_failed": full_failed,
    }
    report_path = Path(args.report)
    report_path.write_text(json.dumps(report, indent=2, ensure_ascii=False), encoding="utf-8")
    print(f"[DONE] Laporan tersimpan di {report_path}")
    print(
        f"       Ringkasan -> OK: {ok_cnt}, Skip (tidak ditimpa): {skip_cnt}, "
        f"Partial Failed: {len(partial_failed)}, Full Failed: {len(full_failed)}"
    )


if __name__ == "__main__":
    main()