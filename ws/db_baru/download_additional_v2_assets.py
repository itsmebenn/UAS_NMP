#!/usr/bin/env python3
"""
OmniShelf Additional V2 Assets Downloader (4,000 Items) - 5 API Sources per Category
====================================================================================
Downloads official posters and 16:9 banners for all 4,000 items in:
  - omnishelf_additional_v2_local.sql
  - omnishelf_additional_v2_external.sql

Prompts for TMDB API Key FIRST at startup (or reads --tmdb-api-key / TMDB_API_KEY).
Includes 5 distinct API / fallback sources per category:

  [MOVIE - 5 Sources]
    1. TMDB API (api.themoviedb.org/3/search/movie) - poster w500 + native 16:9 backdrop w1280
    2. Apple iTunes Movie Search API (itunes.apple.com/search?entity=movie)
    3. Jikan / MyAnimeList API (api.jikan.moe/v4/anime)
    4. Internet Archive Advanced Search API (archive.org/advancedsearch.php)
    5. Wikipedia REST API (en.wikipedia.org & id.wikipedia.org)

  [BOOK - 5 Sources]
    1. Open Library Covers by ISBN (covers.openlibrary.org/b/isbn/{isbn}-L.jpg?default=false)
    2. Open Library Search API (openlibrary.org/search.json -> cover_i)
    3. Google Books API (www.googleapis.com/books/v1/volumes)
    4. Apple iTunes Ebook Search API (itunes.apple.com/search?entity=ebook)
    5. Wikipedia REST API (en.wikipedia.org & id.wikipedia.org)

  [MUSIC - 5 Sources]
    1. Deezer Search API (api.deezer.com/search -> cover_xl / cover_big)
    2. Apple iTunes Song Search API (itunes.apple.com/search?entity=song)
    3. MusicBrainz + Cover Art Archive (musicbrainz.org + coverartarchive.org)
    4. TheAudioDB Free Public API (www.theaudiodb.com/api/v1/json/2/searchtrack.php)
    5. Wikipedia REST API (en.wikipedia.org & id.wikipedia.org)

  [GAME - 5 Sources]
    1. Steam Store Search API + Steam Akamai CDN (store.steampowered.com/api/storesearch/)
    2. CheapShark Game Search API (www.cheapshark.com/api/1.0/games -> Steam AppID / thumb)
    3. GOG Catalog API (embed.gog.com/games/ajax/filtered?mediaType=game)
    4. Wikidata / Wikimedia Commons API (www.wikidata.org/w/api.php)
    5. Wikipedia REST API (en.wikipedia.org & id.wikipedia.org)

Report (`download_additional_v2_report.json`) clearly separates:
  - `partial_failed`: items where ONLY poster OR ONLY banner failed (with `missing`: "poster"|"banner")
  - `full_failed`: items where BOTH poster AND banner failed

Usage:
  python3 download_additional_v2_assets.py
  python3 download_additional_v2_assets.py --workers 6
  python3 download_additional_v2_assets.py --category movie --tmdb-api-key YOUR_KEY
  python3 download_additional_v2_assets.py --overwrite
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
from typing import Dict, List, Optional, Tuple

try:
    from PIL import Image, ImageFilter, ImageOps, ImageStat  # type: ignore

    HAS_PIL = True
except ImportError:
    HAS_PIL = False

USER_AGENT = (
    "OmniShelfAssetDownloader/3.0 "
    "(Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36)"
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
        "5. Wikipedia REST API (en.wikipedia.org & id.wikipedia.org)",
    ],
    "book": [
        "1. Open Library ISBN Covers (covers.openlibrary.org/b/isbn/)",
        "2. Open Library Search API (openlibrary.org/search.json)",
        "3. Google Books API (www.googleapis.com/books/v1/volumes)",
        "4. Apple iTunes Ebook Search (itunes.apple.com/search?entity=ebook)",
        "5. Wikipedia REST API (en.wikipedia.org & id.wikipedia.org)",
    ],
    "music": [
        "1. Deezer Search API (api.deezer.com/search)",
        "2. Apple iTunes Song Search (itunes.apple.com/search?entity=song)",
        "3. MusicBrainz + Cover Art Archive (musicbrainz.org + coverartarchive.org)",
        "4. TheAudioDB Public API (www.theaudiodb.com/api/v1/json/2/)",
        "5. Wikipedia REST API (en.wikipedia.org & id.wikipedia.org)",
    ],
    "game": [
        "1. Steam Store Search + Akamai CDN (store.steampowered.com/api/storesearch/)",
        "2. CheapShark Game Search API (www.cheapshark.com/api/1.0/games)",
        "3. GOG Catalog API (embed.gog.com/games/ajax/filtered)",
        "4. Wikidata / Wikimedia Commons API (www.wikidata.org/w/api.php)",
        "5. Wikipedia REST API (en.wikipedia.org & id.wikipedia.org)",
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
    """Parse all rows across all INSERT INTO media_items ... VALUES blocks."""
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


def http_get_bytes(
    url: str,
    timeout: float = 15.0,
    headers: Optional[Dict[str, str]] = None,
    retries: int = 2,
) -> Optional[bytes]:
    req_headers = {"User-Agent": USER_AGENT, "Accept": "*/*"}
    if headers:
        req_headers.update(headers)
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


def is_valid_image_bytes(data: Optional[bytes], min_bytes: int = 2500) -> bool:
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
                # Reject blank/solid-color placeholder images
                if max(stat.stddev) < 4.5:
                    return False
        except Exception:
            return False
    return True


def is_valid_existing_file(path: Path) -> bool:
    if not path.exists():
        return False
    try:
        data = path.read_bytes()
        return is_valid_image_bytes(data)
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
    """Create a sleek 1600x900 16:9 banner using blurred poster backdrop + sharp centered cover."""
    target_path.parent.mkdir(parents=True, exist_ok=True)
    if not HAS_PIL:
        return save_as_jpeg(poster_bytes, target_path)
    try:
        with Image.open(BytesIO(poster_bytes)) as im:
            src = im.convert("RGB")
            w, h = src.size
            # If already landscape (~16:9), smart-fit directly
            if w / max(h, 1) >= 1.45:
                banner = ImageOps.fit(src, (1600, 900), method=Image.Resampling.LANCZOS)
            else:
                bg = ImageOps.fit(src, (1600, 900), method=Image.Resampling.LANCZOS)
                bg = bg.filter(ImageFilter.GaussianBlur(radius=28))
                # Slightly darken backdrop for depth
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
# Common Wikipedia & Wikidata Helpers
# ---------------------------------------------------------------------------
def search_wikipedia_image(query: str, suffix_hints: List[str]) -> Optional[str]:
    for lang in ("en", "id"):
        candidates = [query] + [f"{query} ({h})" for h in suffix_hints]
        for cand in candidates:
            slug = urllib.parse.quote(cand.replace(" ", "_"))
            url = f"https://{lang}.wikipedia.org/api/rest_v1/page/summary/{slug}"
            data = http_get_json(url, host_key=f"wiki_{lang}", min_interval=0.12)
            if not data:
                continue
            orig = (data.get("originalimage") or {}).get("source")
            thumb = (data.get("thumbnail") or {}).get("source")
            img_url = orig or thumb
            if img_url and not img_url.lower().endswith(".svg"):
                return img_url
        # Fallback: opensearch top hit
        search_url = (
            f"https://{lang}.wikipedia.org/w/api.php?action=opensearch"
            f"&search={urllib.parse.quote_plus(query)}&limit=3&format=json"
        )
        res = http_get_json(search_url, host_key=f"wiki_{lang}", min_interval=0.12)
        if isinstance(res, list) and len(res) >= 2 and res[1]:
            for page_title in res[1][:2]:
                slug = urllib.parse.quote(page_title.replace(" ", "_"))
                data = http_get_json(
                    f"https://{lang}.wikipedia.org/api/rest_v1/page/summary/{slug}",
                    host_key=f"wiki_{lang}",
                    min_interval=0.12,
                )
                if not data:
                    continue
                img_url = (data.get("originalimage") or {}).get("source") or (
                    data.get("thumbnail") or {}
                ).get("source")
                if img_url and not img_url.lower().endswith(".svg"):
                    return img_url
    return None


def search_wikidata_image(query: str) -> Optional[str]:
    url = (
        "https://www.wikidata.org/w/api.php?action=wbsearchentities"
        f"&search={urllib.parse.quote_plus(query)}&language=en&limit=3&format=json"
    )
    data = http_get_json(url, host_key="wikidata", min_interval=0.2)
    if not data or not data.get("search"):
        return None
    for ent in data["search"][:2]:
        qid = ent.get("id")
        if not qid:
            continue
        ent_url = (
            f"https://www.wikidata.org/w/api.php?action=wbgetclaims"
            f"&entity={qid}&property=P18&format=json"
        )
        claims = http_get_json(ent_url, host_key="wikidata", min_interval=0.2)
        p18 = ((claims or {}).get("claims") or {}).get("P18") or []
        if p18:
            fname = (
                p18[0].get("mainsnak", {}).get("datavalue", {}).get("value")
            )
            if fname and not str(fname).lower().endswith(".svg"):
                fn_q = urllib.parse.quote(str(fname).replace(" ", "_"))
                return f"https://commons.wikimedia.org/wiki/Special:FilePath/{fn_q}?width=800"
    return None


# ---------------------------------------------------------------------------
# CATEGORY 1: MOVIE (5 API Sources)
# ---------------------------------------------------------------------------
def resolve_movie_urls(item: MediaItem, tmdb_key: str) -> Tuple[Optional[str], Optional[str], str]:
    title = clean_search_title(item.title)
    short_t = short_search_title(item.title)
    year = item.release_year

    # Source 1: TMDB API (Poster + Native 16:9 Backdrop)
    if tmdb_key:
        headers, param = build_tmdb_headers_and_param(tmdb_key)
        for q_title, use_year in ((title, True), (title, False), (short_t, False)):
            y_param = f"&year={year}" if use_year else ""
            url = (
                f"https://api.themoviedb.org/3/search/movie"
                f"?query={urllib.parse.quote_plus(q_title)}{y_param}{param}"
            )
            data = http_get_json(url, host_key="tmdb", min_interval=0.08, headers=headers)
            results = (data or {}).get("results") or []
            for r in results[:3]:
                pp = r.get("poster_path")
                bp = r.get("backdrop_path")
                if pp:
                    p_url = f"https://image.tmdb.org/t/p/w500{pp}"
                    b_url = f"https://image.tmdb.org/t/p/w1280{bp}" if bp else None
                    return p_url, b_url, "1:tmdb"

    # Source 2: Apple iTunes Movie Search API
    for q_title in (f"{title} {year}", title, short_t):
        url = (
            "https://itunes.apple.com/search?"
            f"term={urllib.parse.quote_plus(q_title)}&entity=movie&limit=5"
        )
        data = http_get_json(url, host_key="itunes", min_interval=0.25)
        for r in (data or {}).get("results") or []:
            art = r.get("artworkUrl100")
            if art:
                hi = re.sub(r"\d+x\d+bb\.(jpg|png)", "1000x1000bb.jpg", art)
                return hi, None, "2:itunes_movie"

    # Source 3: Jikan / MyAnimeList API (great for anime & Japanese animated films)
    url = f"https://api.jikan.moe/v4/anime?q={urllib.parse.quote_plus(title)}&type=movie&limit=3"
    data = http_get_json(url, host_key="jikan", min_interval=0.45)
    for r in (data or {}).get("data") or []:
        img = ((r.get("images") or {}).get("jpg") or {}).get("large_image_url")
        if img:
            return img, None, "3:jikan_mal"

    # Source 4: Internet Archive Advanced Search API
    ia_q = urllib.parse.quote_plus(f'title:("{title}") AND mediatype:(movies OR image)')
    ia_url = (
        f"https://archive.org/advancedsearch.php?q={ia_q}"
        "&fl[]=identifier&rows=3&output=json"
    )
    data = http_get_json(ia_url, host_key="archive", min_interval=0.35)
    for doc in ((data or {}).get("response") or {}).get("docs") or []:
        ident = doc.get("identifier")
        if ident:
            return f"https://archive.org/services/img/{urllib.parse.quote(ident)}", None, "4:internet_archive"

    # Source 5: Wikipedia REST API (en & id)
    wiki_img = search_wikipedia_image(title, [f"{year} film", "film"])
    if wiki_img:
        return wiki_img, None, "5:wikipedia"

    return None, None, "none"


# ---------------------------------------------------------------------------
# CATEGORY 2: BOOK (5 API Sources)
# ---------------------------------------------------------------------------
def resolve_book_urls(item: MediaItem) -> Tuple[Optional[str], Optional[str], str]:
    title = clean_search_title(item.title)
    short_t = short_search_title(item.title)
    author = item.creator.split(",")[0].strip()
    isbn = str(item.metadata.get("isbn") or "").strip()

    # Source 1: Open Library Covers by ISBN
    if isbn:
        ol_isbn_url = f"https://covers.openlibrary.org/b/isbn/{isbn}-L.jpg?default=false"
        raw = http_get_bytes(ol_isbn_url, timeout=12.0)
        if is_valid_image_bytes(raw):
            return ol_isbn_url, None, "1:openlibrary_isbn"

    # Source 2: Open Library Search API (cover_i)
    for q in (f"{title} {author}", title, short_t):
        url = (
            "https://openlibrary.org/search.json?"
            f"q={urllib.parse.quote_plus(q)}&limit=5&fields=title,cover_i,isbn"
        )
        data = http_get_json(url, host_key="openlibrary", min_interval=0.25)
        for doc in (data or {}).get("docs") or []:
            cover_i = doc.get("cover_i")
            if cover_i:
                cand = f"https://covers.openlibrary.org/b/id/{cover_i}-L.jpg?default=false"
                return cand, None, "2:openlibrary_search"

    # Source 3: Google Books API
    for q in (f"intitle:{title}+inauthor:{author}", f"{title} {author}", short_t):
        url = f"https://www.googleapis.com/books/v1/volumes?q={urllib.parse.quote_plus(q)}&maxResults=5"
        data = http_get_json(url, host_key="gbooks", min_interval=0.35)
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
                return thumb, None, "3:google_books"

    # Source 4: Apple iTunes Ebook Search API
    for q in (f"{title} {author}", title):
        url = (
            "https://itunes.apple.com/search?"
            f"term={urllib.parse.quote_plus(q)}&entity=ebook&limit=5"
        )
        data = http_get_json(url, host_key="itunes", min_interval=0.25)
        for r in (data or {}).get("results") or []:
            art = r.get("artworkUrl100")
            if art:
                hi = re.sub(r"\d+x\d+bb\.(jpg|png)", "1000x1000bb.jpg", art)
                return hi, None, "4:itunes_ebook"

    # Source 5: Wikipedia REST API (en & id)
    wiki_img = search_wikipedia_image(title, ["novel", "book"])
    if wiki_img:
        return wiki_img, None, "5:wikipedia"

    return None, None, "none"


# ---------------------------------------------------------------------------
# CATEGORY 3: MUSIC (5 API Sources)
# ---------------------------------------------------------------------------
def resolve_music_urls(item: MediaItem) -> Tuple[Optional[str], Optional[str], str]:
    title = clean_search_title(item.title)
    artist = item.creator.split(",")[0].strip()

    # Source 1: Deezer Search API
    for q in (f'artist:"{artist}" track:"{title}"', f"{artist} {title}", title):
        url = f"https://api.deezer.com/search?q={urllib.parse.quote_plus(q)}&limit=5"
        data = http_get_json(url, host_key="deezer", min_interval=0.18)
        for r in (data or {}).get("data") or []:
            alb = r.get("album") or {}
            cov = alb.get("cover_xl") or alb.get("cover_big") or alb.get("cover_medium")
            if cov:
                return cov, None, "1:deezer"

    # Source 2: Apple iTunes Song Search API
    for q in (f"{artist} {title}", title):
        url = (
            "https://itunes.apple.com/search?"
            f"term={urllib.parse.quote_plus(q)}&entity=song&limit=5"
        )
        data = http_get_json(url, host_key="itunes", min_interval=0.25)
        for r in (data or {}).get("results") or []:
            art = r.get("artworkUrl100")
            if art:
                hi = re.sub(r"\d+x\d+bb\.(jpg|png)", "1000x1000bb.jpg", art)
                return hi, None, "2:itunes_song"

    # Source 3: MusicBrainz + Cover Art Archive
    mb_q = urllib.parse.quote_plus(f'recording:"{title}" AND artist:"{artist}"')
    mb_url = f"https://musicbrainz.org/ws/2/recording/?query={mb_q}&limit=3&fmt=json"
    mb_data = http_get_json(
        mb_url,
        host_key="musicbrainz",
        min_interval=1.05,
        headers={"User-Agent": "OmniShelfAssetDownloader/3.0 (https://omnishelf.local)"},
    )
    for rec in (mb_data or {}).get("recordings") or []:
        for rel in (rec.get("releases") or [])[:2]:
            mbid = rel.get("id")
            if mbid:
                caa_url = f"https://coverartarchive.org/release/{mbid}/front-500"
                return caa_url, None, "3:musicbrainz_caa"

    # Source 4: TheAudioDB Free Public API
    adb_url = (
        "https://www.theaudiodb.com/api/v1/json/2/searchtrack.php?"
        f"s={urllib.parse.quote_plus(artist)}&t={urllib.parse.quote_plus(title)}"
    )
    adb_data = http_get_json(adb_url, host_key="theaudiodb", min_interval=0.4)
    for tr in (adb_data or {}).get("track") or []:
        thumb = tr.get("strTrackThumb")
        if thumb:
            return thumb, None, "4:theaudiodb"

    # Source 5: Wikipedia REST API (en & id)
    wiki_img = search_wikipedia_image(f"{title}", [f"{artist} song", "song"])
    if wiki_img:
        return wiki_img, None, "5:wikipedia"

    return None, None, "none"


# ---------------------------------------------------------------------------
# CATEGORY 4: GAME (5 API Sources)
# ---------------------------------------------------------------------------
def resolve_game_urls(item: MediaItem) -> Tuple[Optional[str], Optional[str], str]:
    title = clean_search_title(item.title)
    short_t = short_search_title(item.title)

    # Check if external_url already has a Steam AppID
    ext_url = str(item.metadata.get("external_url") or "")
    m = re.search(r"/app/(\d+)", ext_url)
    steam_appid = m.group(1) if m else None

    # Source 1: Steam Store Search API + Steam Akamai CDN
    if not steam_appid:
        for q in (title, short_t):
            s_url = (
                "https://store.steampowered.com/api/storesearch/?"
                f"term={urllib.parse.quote_plus(q)}&l=english&cc=US"
            )
            data = http_get_json(s_url, host_key="steam", min_interval=0.25)
            items = (data or {}).get("items") or []
            if items:
                steam_appid = str(items[0].get("id") or "")
                if steam_appid:
                    break

    if steam_appid:
        poster_cands = [
            f"https://cdn.akamai.steamstatic.com/steam/apps/{steam_appid}/library_600x900_2x.jpg",
            f"https://cdn.akamai.steamstatic.com/steam/apps/{steam_appid}/library_600x900.jpg",
            f"https://cdn.akamai.steamstatic.com/steam/apps/{steam_appid}/header.jpg",
        ]
        banner_cands = [
            f"https://cdn.akamai.steamstatic.com/steam/apps/{steam_appid}/library_hero.jpg",
            f"https://cdn.akamai.steamstatic.com/steam/apps/{steam_appid}/page_bg_generated_v6b.jpg",
            f"https://cdn.akamai.steamstatic.com/steam/apps/{steam_appid}/header.jpg",
        ]
        p_ok = next((u for u in poster_cands if is_valid_image_bytes(http_get_bytes(u, timeout=10.0))), None)
        b_ok = next((u for u in banner_cands if is_valid_image_bytes(http_get_bytes(u, timeout=10.0))), None)
        if p_ok:
            return p_ok, b_ok, "1:steam_cdn"

    # Source 2: CheapShark Game Search API
    cs_url = f"https://www.cheapshark.com/api/1.0/games?title={urllib.parse.quote_plus(title)}&limit=5"
    cs_data = http_get_json(cs_url, host_key="cheapshark", min_interval=0.3)
    if isinstance(cs_data, list):
        for g in cs_data[:3]:
            sid = g.get("steamAppID")
            if sid:
                p_u = f"https://cdn.akamai.steamstatic.com/steam/apps/{sid}/library_600x900_2x.jpg"
                b_u = f"https://cdn.akamai.steamstatic.com/steam/apps/{sid}/library_hero.jpg"
                if is_valid_image_bytes(http_get_bytes(p_u, timeout=10.0)):
                    return p_u, b_u, "2:cheapshark_steam"
            thumb = g.get("thumb")
            if thumb:
                return thumb, None, "2:cheapshark"

    # Source 3: GOG Catalog API
    gog_url = (
        "https://embed.gog.com/games/ajax/filtered?mediaType=game&"
        f"search={urllib.parse.quote_plus(title)}"
    )
    gog_data = http_get_json(gog_url, host_key="gog", min_interval=0.3)
    for prod in ((gog_data or {}).get("products") or [])[:3]:
        img = prod.get("image")
        if img:
            base = img if img.startswith("http") else f"https:{img}"
            return f"{base}_product_card_v2_mobile_slider_639.jpg", f"{base}_bg_crop_1680x655.jpg", "3:gog"

    # Source 4: Wikidata / Wikimedia Commons API
    wd_img = search_wikidata_image(f"{title} video game") or search_wikidata_image(title)
    if wd_img:
        return wd_img, None, "4:wikidata"

    # Source 5: Wikipedia REST API (en & id)
    wiki_img = search_wikipedia_image(title, ["video game", "game"])
    if wiki_img:
        return wiki_img, None, "5:wikipedia"

    return None, None, "none"


# ---------------------------------------------------------------------------
# Worker: Download & Validate Poster + Banner for 1 Item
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

    if item.media_type == "movie":
        p_url, b_url, source = resolve_movie_urls(item, tmdb_key)
    elif item.media_type == "book":
        p_url, b_url, source = resolve_book_urls(item)
    elif item.media_type == "music":
        p_url, b_url, source = resolve_music_urls(item)
    else:
        p_url, b_url, source = resolve_game_urls(item)

    poster_bytes: Optional[bytes] = None
    if has_poster:
        poster_bytes = poster_path.read_bytes()
    elif p_url:
        raw = http_get_bytes(p_url, timeout=16.0)
        if is_valid_image_bytes(raw):
            if save_as_jpeg(raw, poster_path):
                has_poster = True
                poster_bytes = raw

    resolved_banner_url = b_url or ""
    if not has_banner:
        if b_url:
            b_raw = http_get_bytes(b_url, timeout=16.0)
            if is_valid_image_bytes(b_raw) and save_as_jpeg(b_raw, banner_path):
                has_banner = True
        if not has_banner and poster_bytes:
            if generate_16x9_banner_from_poster(poster_bytes, banner_path):
                has_banner = True
                if p_url:
                    resolved_banner_url = make_weserv_banner_url(p_url)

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
        "source": source,
        "poster_url": p_url or "",
        "banner_url": resolved_banner_url,
        "local_poster": item.local_poster_path,
        "local_banner": item.local_banner_path,
    }


def update_external_sql_urls(external_sql: Path, updates: Dict[Tuple[str, str], Tuple[str, str]]) -> int:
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
                    if new_p and old_p:
                        updated_line = updated_line.replace(f"'{sql_escape(old_p)}'", f"'{sql_escape(new_p)}'", 1)
                    if new_b and old_b:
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
    """Prompt the user for TMDB API Key FIRST when running the script."""
    if cli_key:
        return cli_key.strip()

    env_key = os.environ.get("TMDB_API_KEY", "").strip()
    print("=" * 72)
    print("  OmniShelf V2 Asset Downloader (4,000 Items | 5 API Sources/Category)")
    print("=" * 72)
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

    print("[TMDB] Untuk poster & backdrop 16:9 film kualitas terbaik, masukkan TMDB API Key Anda.")
    print("       (Mendukung TMDB v3 API Key maupun v4 Read Access Bearer Token)")
    ans = input(
        "Masukkan TMDB API Key (atau tekan Enter untuk lewati & pakai 4 API fallback film): "
    ).strip()
    return ans


def main() -> None:
    parser = argparse.ArgumentParser(
        description="Download poster & 16:9 banner untuk 4,000 item OmniShelf V2 (5 API/kategori)."
    )
    parser.add_argument("--local-sql", default="omnishelf_additional_v2_local.sql")
    parser.add_argument("--external-sql", default="omnishelf_additional_v2_external.sql")
    parser.add_argument("--output-root", default=".", help="Root folder tempat omnishelf/assets/... dibuat")
    parser.add_argument("--tmdb-api-key", default=None, help="TMDB API Key (v3 atau v4 Bearer Token)")
    parser.add_argument("--workers", type=int, default=4, help="Jumlah thread paralel (default: 4)")
    parser.add_argument("--category", choices=["movie", "book", "music", "game"], default=None)
    parser.add_argument("--limit", type=int, default=0, help="Batasi jumlah item untuk uji coba (0 = semua)")
    parser.add_argument("--overwrite", action="store_true", help="Timpa file gambar yang sudah ada")
    parser.add_argument("--no-update-external-sql", action="store_true", help="Jangan update URL di SQL external")
    parser.add_argument("--report", default="download_additional_v2_report.json")
    args = parser.parse_args()

    # 1. Wajib minta TMDB API Key terlebih dahulu saat script dijalankan
    tmdb_key = prompt_tmdb_api_key(args.tmdb_api_key)
    if tmdb_key:
        print("[TMDB] Memverifikasi TMDB API Key...")
        if validate_tmdb_api_key(tmdb_key):
            print("[TMDB] OK! TMDB API Key valid dan aktif sebagai sumber utama kategori Movie.\n")
        else:
            print("[TMDB] Peringatan: TMDB API Key tidak merespons valid (atau tidak ada koneksi). Fallback tetap aktif.\n")
    else:
        print("[TMDB] Dilewati. Kategori Movie akan langsung memakai 4 API fallback (iTunes, Jikan, Archive, Wikipedia).\n")

    print("Daftar 5 Sumber API / Fallback per Kategori:")
    for cat, srcs in API_SOURCES_SUMMARY.items():
        print(f"  - {cat.upper()}:")
        for s in srcs:
            print(f"      {s}")
    print()

    if not HAS_PIL:
        print("[INFO] Pillow belum terpasang (pip install Pillow) — validasi gambar & generator banner 16:9 akan berjalan dalam mode dasar.\n")

    local_sql = Path(args.local_sql)
    external_sql = Path(args.external_sql)
    if not local_sql.exists():
        print(f"[ERROR] File tidak ditemukan: {local_sql}")
        sys.exit(1)

    items = load_items(local_sql, external_sql)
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

    # Update external SQL with resolved live CDN URLs
    updated_rows = 0
    if not args.no_update_external_sql and external_sql.exists():
        updates = {
            (r["title"], r["type"]): (r["poster_url"], r["banner_url"])
            for r in results
            if r["status"] in ("ok", "partial_failed") and (r["poster_url"] or r["banner_url"])
        }
        updated_rows = update_external_sql_urls(external_sql, updates)
        print(f"\n[SQL] {updated_rows:,} baris URL live CDN diperbarui di {external_sql}")

    partial_failed = sorted(
        [r for r in results if r["status"] == "partial_failed"], key=lambda x: x["index"]
    )
    full_failed = sorted(
        [r for r in results if r["status"] == "full_failed"], key=lambda x: x["index"]
    )

    report = {
        "summary": {
            "total_processed": len(items),
            "ok": ok_cnt,
            "skipped": skip_cnt,
            "partial_failed_count": len(partial_failed),
            "full_failed_count": len(full_failed),
            "external_sql_rows_updated": updated_rows,
            "tmdb_api_key_provided": bool(tmdb_key),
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
        f"       Ringkasan -> OK: {ok_cnt}, Skip: {skip_cnt}, "
        f"Partial Failed: {len(partial_failed)}, Full Failed: {len(full_failed)}"
    )


if __name__ == "__main__":
    main()
