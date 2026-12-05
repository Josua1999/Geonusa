#!/usr/bin/env python3
"""Build compact power-grid GeoJSON files consumed by the Atlas page.

Default mode (`--from-web` or no args): fetches the 8 regional datasets
(`data_{jamali,sumatra,kalimantan,sulawesi,maluku,papua,ntb,ntt}.js`)
directly from https://indonesiapowermap.com/web/ so full multi-vertex
transmission LineStrings, interconnectors, substations, RUPTL 2025-2034
enrichment, and PLTP-to-grid electrical connections are preserved accurately.

Legacy CSV mode:
  python3 scripts/build_power_grid_geojson.py <generators.csv> <substations.csv> <transmission.csv>
Output: public/data/power-{generators,substations,transmission,pltp-connections}.geojson
"""
import csv
import json
import math
import os
import subprocess
import sys

OUT_DIR = os.path.join(os.path.dirname(__file__), '..', 'public', 'data')

REGIONS = ['jamali', 'sumatra', 'kalimantan', 'sulawesi', 'maluku', 'papua', 'ntb', 'ntt']
IPM_BASE = 'https://indonesiapowermap.com/web'

# Same spatial threshold as preview_indonesia.html (CONNECT_THRESHOLD_M = 1000, slightly padded for GI coordinates)
SUB_CONNECT_THRESHOLD_KM = 1.2
PLTP_TX_THRESHOLD_KM = 3.5
PLTP_FEEDER_TX_MAX_KM = 2.5
PLTP_FEEDER_SUB_MAX_KM = 40.0

# Technology -> normalized fuel group used for map styling
TECH_GROUP = {
    'PLTP': 'geothermal',
    'PLTA': 'hydro', 'PLTM': 'hydro', 'PLTMH': 'hydro', 'PLTAL': 'hydro',
    'PLTS': 'solar',
    'PLTB': 'wind',
    'PLTU': 'coal',
    'PLTG': 'gas', 'PLTGU': 'gas', 'PLTMG': 'gas',
    'PLTD': 'diesel',
    'PLTBm': 'other', 'PLT Biomass': 'other', 'PLT Biomas': 'other',
    'PLTBg': 'other', 'PLTSa': 'other', 'BESS': 'other',
}
FUEL_GROUP = {
    'geothermal': 'geothermal', 'hydro': 'hydro', 'solar': 'solar', 'wind': 'wind',
    'coal': 'coal', 'gas': 'gas', 'diesel': 'diesel', 'oil': 'diesel',
}

# Short letter shown inside generator markers (same convention as indonesiapowermap.com)
TECH_LETTER = {
    'PLTU': 'U', 'PLTGU': 'GU', 'PLTG': 'G', 'PLTA': 'A', 'PLTM': 'M', 'PLTMH': 'M',
    'PLTP': 'P', 'PLTS': 'S', 'PLTB': 'B', 'PLTD': 'D', 'PLTMG': 'MG', 'PLTSa': 'Sa',
    'PLTBm': 'BM', 'PLT Biomass': 'BM', 'PLT Biomas': 'BM', 'PLTBg': 'BG',
    'PLTAL': 'AL', 'BESS': 'BE',
}

VOLT_COLORS = {
    750: '#d62728',
    500: '#d62728',
    275: '#9467bd',
    230: '#9467bd',
    150: '#1f77b4',
    70: '#2ca02c',
    0: '#666666',
}


def load_csv(path):
    with open(path, encoding='utf-8-sig', newline='') as fh:
        return list(csv.DictReader(fh))


def num(value):
    try:
        if value is None or value == '':
            return None
        return float(value)
    except (TypeError, ValueError):
        return None


def clean_str(value):
    s = str(value or '').strip()
    return s if s else None


def kv_values(raw):
    """'150/20' -> [150.0, 20.0]; '150.0' -> [150.0]"""
    out = []
    for part in str(raw or '').replace(';', '/').split('/'):
        n = num(part.strip())
        if n:
            out.append(n)
    return out


def snap_kv(kv):
    """Snap to the standard classes used on the map."""
    if kv is None:
        return 0
    if kv >= 700:
        return 750
    if kv >= 400:
        return 500
    if kv >= 225:
        return 275
    if kv >= 110:
        return 150
    if kv >= 60:
        return 70
    return int(kv)


def rnd(v):
    return round(float(v), 5)


def is_planned(row_id):
    return str(row_id or '').startswith('RUPTL')


def haversine_km(lon1, lat1, lon2, lat2):
    r = 6371.0
    p1, p2 = math.radians(lat1), math.radians(lat2)
    dp = math.radians(lat2 - lat1)
    dl = math.radians(lon2 - lon1)
    a = math.sin(dp / 2) ** 2 + math.cos(p1) * math.cos(p2) * math.sin(dl / 2) ** 2
    return 2 * r * math.atan2(math.sqrt(a), math.sqrt(max(0.0, 1 - a)))


def point_to_segment_km(px, py, ax, ay, bx, by):
    """Closest point on segment (a, b) to p=(px, py) and distance in km."""
    cos_lat = math.cos(math.radians(py)) or 1.0
    kx = 111.320 * cos_lat
    ky = 110.574
    dx = (bx - ax) * kx
    dy = (by - ay) * ky
    len_sq = dx * dx + dy * dy
    if len_sq <= 1e-12:
        return ax, ay, math.hypot((px - ax) * kx, (py - ay) * ky)
    t = ((px - ax) * kx * dx + (py - ay) * ky * dy) / len_sq
    t = max(0.0, min(1.0, t))
    cx = ax + t * (bx - ax)
    cy = ay + t * (by - ay)
    dist_km = math.hypot((px - cx) * kx, (py - cy) * ky)
    return cx, cy, dist_km


def point_to_polyline_km(px, py, coords):
    """Closest point on LineString coords to (px, py) and distance in km."""
    best_dist = float('inf')
    best_pt = (coords[0][0], coords[0][1])
    for i in range(len(coords) - 1):
        ax, ay = coords[i][0], coords[i][1]
        bx, by = coords[i + 1][0], coords[i + 1][1]
        cx, cy, d = point_to_segment_km(px, py, ax, ay, bx, by)
        if d < best_dist:
            best_dist = d
            best_pt = (cx, cy)
    return best_pt[0], best_pt[1], best_dist


def write(name, features):
    path = os.path.join(OUT_DIR, name)
    with open(path, 'w', encoding='utf-8') as fh:
        json.dump({'type': 'FeatureCollection', 'features': features}, fh, separators=(',', ':'), ensure_ascii=False)
    print(f'{name}: {len(features)} features, {os.path.getsize(path) / 1024:.0f} KB')


def deduplicate_geothermal(raw_feats):
    """Preserve every distinct PLTP coordinate from RUPTL & IPM; aggregate stacked RUPTL units at the exact same point."""
    feats = []
    geo_by_coord_tier = {}

    def infer_pltp_name(feat):
        p = feat['properties']
        name = (p.get('name') or '').strip()
        if name and not name.startswith('PLTP (tanpa') and name != '(unnamed)':
            return name
        lon, lat = feat['geometry']['coordinates']
        fid = str(p.get('id') or '')
        if fid == 'GEN-JMB-0021':
            return 'PLTP Salak (RUPTL)'
        if 106.60 <= lon <= 106.72 and -6.80 <= lat <= -6.70:
            return f'PLTP Gunung Salak ({fid})' if fid else 'PLTP Gunung Salak Unit'
        if 107.38 <= lon <= 107.48 and -7.22 <= lat <= -7.14:
            return f'PLTP Patuha ({fid})' if fid else 'PLTP Patuha Unit'
        if 107.75 <= lon <= 107.83 and -7.18 <= lat <= -7.10:
            return f'PLTP Kamojang ({fid})' if fid else 'PLTP Kamojang Unit'
        if 107.68 <= lon <= 107.76 and -7.25 <= lat <= -7.19:
            return f'PLTP Darajat ({fid})' if fid else 'PLTP Darajat Unit'
        return f'PLTP ({fid})' if fid else 'PLTP Unit'

    for feat in raw_feats:
        p = feat['properties']
        if p.get('fuel') == 'geothermal':
            p['name'] = infer_pltp_name(feat)
            lon, lat = feat['geometry']['coordinates']
            planned = bool(p.get('planned'))
            key = (round(lon, 5), round(lat, 5), planned)
            mw = p.get('mw')
            cod = p.get('cod')
            if key not in geo_by_coord_tier:
                p['unit_count'] = 1
                geo_by_coord_tier[key] = feat
            else:
                existing = geo_by_coord_tier[key]['properties']
                if planned:
                    existing_mw = existing.get('mw') or 0
                    add_mw = mw or 0
                    existing['mw'] = round(existing_mw + add_mw, 2) if (existing_mw + add_mw) > 0 else existing.get('mw')
                    existing['unit_count'] = (existing.get('unit_count') or 1) + 1
                    base_name = existing['name'].split(' — ')[0]
                    existing['name'] = f"{base_name} — {existing['unit_count']} Unit"
                    if cod and existing.get('cod') and str(cod) not in str(existing['cod']):
                        years = sorted({*str(existing['cod']).split('–'), str(cod)})
                        existing['cod'] = f"{years[0]}–{years[-1]}"
                elif (mw or 0) > (existing.get('mw') or 0):
                    geo_by_coord_tier[key] = feat
            continue
        feats.append(feat)

    # Slight visual offset (+0.006 lon) only when a RUPTL planned PLTP sits on the exact same coord as an operational PLTP
    op_coords = {
        (round(f['geometry']['coordinates'][0], 4), round(f['geometry']['coordinates'][1], 4))
        for f in geo_by_coord_tier.values()
        if not f['properties'].get('planned')
    }
    for feat in geo_by_coord_tier.values():
        if feat['properties'].get('planned'):
            lon, lat = feat['geometry']['coordinates']
            if (round(lon, 4), round(lat, 4)) in op_coords:
                feat['geometry']['coordinates'] = [rnd(lon + 0.006), lat]
        feats.append(feat)
    return feats


def tx_summary(feat, dist_km=None, connection_via=None):
    p = feat['properties']
    kv = p.get('kv') or 0
    out = {
        'id': p.get('id'),
        'name': p.get('name') or (f'Transmisi {kv} kV' if kv else 'Transmisi RUPTL'),
        'kv': kv,
        'kv_label': p.get('kv_label') or (f'{kv} kV' if kv else 'RUPTL'),
        'km': round(p['km'], 1) if p.get('km') is not None else None,
        'color': p.get('color') or VOLT_COLORS.get(kv, '#666666'),
        'weight': p.get('weight') or 1.5,
        'planned': bool(p.get('planned')),
        'endpoints': (
            f"{p['circuit_from_name']} — {p['circuit_to_name']}"
            if p.get('circuit_from_name') and p.get('circuit_to_name')
            else (f"{p['from_bus']} — {p['to_bus']}" if p.get('from_bus') or p.get('to_bus') else None)
        ),
        'match_tier': p.get('match_tier'),
        'ruptl_id': p.get('ruptl_id'),
        'cod': p.get('cod'),
    }
    if dist_km is not None:
        out['distance_km'] = round(dist_km, 2)
    if connection_via:
        out['connection_via'] = connection_via
    return out


def enrich_grid_connections(gen_feats, sub_feats, trm_feats):
    """Precompute GI <-> Transmission and PLTP <-> Grid electrical connections & feeder GeoJSON."""
    # Pre-extract transmission endpoint and bounding box metadata for fast distance filtering
    trm_index = []
    for f in trm_feats:
        coords = f['geometry']['coordinates']
        lons = [c[0] for c in coords]
        lats = [c[1] for c in coords]
        trm_index.append({
            'feat': f,
            'coords': coords,
            'start': coords[0],
            'end': coords[-1],
            'min_lon': min(lons),
            'max_lon': max(lons),
            'min_lat': min(lats),
            'max_lat': max(lats),
        })

    # 1. Substations -> Connected transmission lines (endpoint within 1.2 km, matching preview_indonesia.html)
    sub_connected_map = {}
    sub_index = []
    for sf in sub_feats:
        sx, sy = sf['geometry']['coordinates']
        sub_index.append((sf, sx, sy))
        hits = []
        for t in trm_index:
            # Quick bbox precheck (~0.02 deg)
            d1 = haversine_km(sx, sy, t['start'][0], t['start'][1]) if (abs(sx - t['start'][0]) < 0.03 and abs(sy - t['start'][1]) < 0.03) else 999.0
            d2 = haversine_km(sx, sy, t['end'][0], t['end'][1]) if (abs(sx - t['end'][0]) < 0.03 and abs(sy - t['end'][1]) < 0.03) else 999.0
            d = min(d1, d2)
            if d <= SUB_CONNECT_THRESHOLD_KM:
                hits.append((d, t['feat']))
        hits.sort(key=lambda item: (-(item[1]['properties'].get('kv') or 0), item[0]))
        connected_list = [tx_summary(tf, dist_km=d, connection_via='substation_terminal') for d, tf in hits]
        sf['properties']['connected_lines_json'] = json.dumps(connected_list, separators=(',', ':'), ensure_ascii=False)
        sf['properties']['connected_count'] = len(connected_list)
        sub_connected_map[sf['properties'].get('id')] = connected_list

    # 2. PLTP generators -> nearest Gardu Induk + directly connected / GI-evacuated transmission lines + feeder geometry
    pltp_connections = []
    for gf in gen_feats:
        gp = gf['properties']
        if gp.get('fuel') != 'geothermal':
            continue
        gx, gy = gf['geometry']['coordinates']

        # Nearest Substation
        best_sub = None
        best_sub_dist = float('inf')
        for sf, sx, sy in sub_index:
            if abs(gx - sx) > 1.2 or abs(gy - sy) > 1.2:
                continue
            d = haversine_km(gx, gy, sx, sy)
            if d < best_sub_dist:
                best_sub_dist = d
                best_sub = sf

        if best_sub is None:
            for sf, sx, sy in sub_index:
                d = haversine_km(gx, gy, sx, sy)
                if d < best_sub_dist:
                    best_sub_dist = d
                    best_sub = sf

        nearest_sub_payload = None
        if best_sub is not None and best_sub_dist <= 150.0:
            sp = best_sub['properties']
            sx, sy = best_sub['geometry']['coordinates']
            nearest_sub_payload = {
                'id': sp.get('id'),
                'name': sp.get('name'),
                'kv': sp.get('kv'),
                'kv_max': sp.get('kv_max'),
                'mva': sp.get('mva'),
                'planned': bool(sp.get('planned')),
                'distance_km': round(best_sub_dist, 2),
                'lon': sx,
                'lat': sy,
            }
        gp['nearest_substation_json'] = json.dumps(nearest_sub_payload, separators=(',', ':'), ensure_ascii=False) if nearest_sub_payload else None

        # Transmission lines within 3.5 km of PLTP coordinates (direct spur/tap or adjacent GI trunk)
        direct_tx = []
        best_tx = None
        best_tx_pt = None
        best_tx_dist = float('inf')
        deg_pad = 0.45
        for t in trm_index:
            if gx < t['min_lon'] - deg_pad or gx > t['max_lon'] + deg_pad or gy < t['min_lat'] - deg_pad or gy > t['max_lat'] + deg_pad:
                continue
            cx, cy, d = point_to_polyline_km(gx, gy, t['coords'])
            if d < best_tx_dist:
                best_tx_dist = d
                best_tx = t['feat']
                best_tx_pt = (cx, cy)
            if d <= PLTP_TX_THRESHOLD_KM:
                direct_tx.append((d, t['feat']))

        direct_tx.sort(key=lambda item: (item[0], -(item[1]['properties'].get('kv') or 0)))

        seen_tx_ids = set()
        merged_tx = []
        for d, tf in direct_tx[:10]:
            tid = tf['properties'].get('id')
            if tid and tid not in seen_tx_ids:
                seen_tx_ids.add(tid)
                merged_tx.append(tx_summary(tf, dist_km=d, connection_via='direct_tap' if d <= 0.8 else 'proximal_corridor'))

        # Supplement with lines terminated at the nearest Gardu Induk
        if nearest_sub_payload:
            for item in sub_connected_map.get(nearest_sub_payload['id'], []):
                tid = item.get('id')
                if tid and tid not in seen_tx_ids and len(merged_tx) < 12:
                    seen_tx_ids.add(tid)
                    copy_item = dict(item)
                    copy_item['connection_via'] = f"gi_{nearest_sub_payload['name']}"
                    merged_tx.append(copy_item)

        gp['connected_lines_json'] = json.dumps(merged_tx, separators=(',', ':'), ensure_ascii=False)
        gp['connected_count'] = len(merged_tx)

        # Build feeder LineString from PLTP -> nearest transmission spur OR nearest GI
        use_tx = best_tx is not None and best_tx_pt is not None and best_tx_dist <= PLTP_FEEDER_TX_MAX_KM and (best_sub is None or best_tx_dist <= best_sub_dist + 0.3)
        if use_tx:
            tp = best_tx['properties']
            kv = tp.get('kv') or 0
            target_lon, target_lat = best_tx_pt
            # Skip negligible 0-meter self-links (< 30 m)
            if best_tx_dist >= 0.03:
                pltp_connections.append({
                    'type': 'Feature',
                    'geometry': {
                        'type': 'LineString',
                        'coordinates': [[rnd(gx), rnd(gy)], [rnd(target_lon), rnd(target_lat)]],
                    },
                    'properties': {
                        'pltp_id': gp.get('id'),
                        'pltp_name': gp.get('name'),
                        'region': gp.get('region'),
                        'target_kind': 'transmission',
                        'target_id': tp.get('id'),
                        'target_name': tp.get('name') or (f'Transmisi {kv} kV' if kv else 'Jaringan Transmisi'),
                        'kv': kv,
                        'kv_label': tp.get('kv_label') or (f'{kv} kV' if kv else 'RUPTL'),
                        'color': tp.get('color') or VOLT_COLORS.get(kv, '#2ca02c'),
                        'distance_km': round(best_tx_dist, 2),
                        'planned': bool(gp.get('planned') or tp.get('planned')),
                    },
                })
        elif nearest_sub_payload and nearest_sub_payload['distance_km'] <= PLTP_FEEDER_SUB_MAX_KM and nearest_sub_payload['distance_km'] >= 0.03:
            kv = nearest_sub_payload.get('kv_max') or 0
            pltp_connections.append({
                'type': 'Feature',
                'geometry': {
                    'type': 'LineString',
                    'coordinates': [[rnd(gx), rnd(gy)], [rnd(nearest_sub_payload['lon']), rnd(nearest_sub_payload['lat'])]],
                },
                'properties': {
                    'pltp_id': gp.get('id'),
                    'pltp_name': gp.get('name'),
                    'region': gp.get('region'),
                    'target_kind': 'substation',
                    'target_id': nearest_sub_payload.get('id'),
                    'target_name': f"GI {nearest_sub_payload.get('name')}",
                    'kv': kv,
                    'kv_label': f"{nearest_sub_payload.get('kv')} kV" if nearest_sub_payload.get('kv') else (f'{kv} kV' if kv else 'GI'),
                    'color': VOLT_COLORS.get(kv, '#1f77b4'),
                    'distance_km': nearest_sub_payload['distance_km'],
                    'planned': bool(gp.get('planned') or nearest_sub_payload.get('planned')),
                },
            })

    return pltp_connections


def fetch_web_regions():
    """Fetch and evaluate window.<REGION>_DATA from indonesiapowermap.com via Node."""
    node_script = """
const { execSync } = require('child_process');
const vm = require('vm');
const regions = %s;
const base = %s;
const out = {};
for (const r of regions) {
  const raw = execSync(`curl -fsSL ${base}/data_${r}.js`, { maxBuffer: 50 * 1024 * 1024 }).toString('utf-8');
  const ctx = { window: {} };
  vm.runInNewContext(raw, ctx);
  out[r] = ctx.window[r.toUpperCase() + '_DATA'];
}
process.stdout.write(JSON.stringify(out));
""" % (json.dumps(REGIONS), json.dumps(IPM_BASE))
    raw = subprocess.check_output(['node', '-e', node_script])
    return json.loads(raw.decode('utf-8'))


def build_from_web():
    regions_data = fetch_web_regions()
    trm_feats, sub_feats, gen_raw = [], [], []
    kv_counts = {}

    for region, data in regions_data.items():
        if not data:
            continue

        # 1. Transmission (preserve full multi-vertex LineString coordinates + RUPTL fields)
        for f in (data.get('transmission') or {}).get('features', []):
            coords = (f.get('geometry') or {}).get('coordinates') or []
            if len(coords) < 2:
                continue
            p = f.get('properties') or {}
            kv_raw = num(p.get('voltage_kv_max')) or num(p.get('voltage_kv')) or num(p.get('voltage_kv_ruptl'))
            kv = snap_kv(kv_raw)
            planned = p.get('match_tier') == 'PLANNED_RUPTL'
            is_ic = p.get('is_interconnector') is True
            ic_low = is_ic and p.get('geometry_confidence') == 'low'

            if planned and (p.get('from_bus') or p.get('to_bus')):
                name = f"{p.get('from_bus') or '?'} — {p.get('to_bus') or '?'}"
            elif p.get('circuit_from_name') and p.get('circuit_to_name'):
                name = f"{p.get('circuit_from_name')} — {p.get('circuit_to_name')}"
            elif p.get('from_name') and p.get('to_name'):
                name = f"{p.get('from_name')} — {p.get('to_name')}"
            else:
                name = p.get('name') or None

            default_w = 3.0 if kv >= 500 else (2.5 if kv >= 275 else (1.8 if kv >= 150 else (1.2 if kv >= 70 else 1.5)))
            weight = num(p.get('weight')) or default_w
            color = clean_str(p.get('color')) or VOLT_COLORS.get(kv, '#666666')

            kv_counts[kv] = kv_counts.get(kv, 0) + 1
            trm_feats.append({
                'type': 'Feature',
                'geometry': {
                    'type': 'LineString',
                    'coordinates': [[rnd(c[0]), rnd(c[1])] for c in coords],
                },
                'properties': {
                    'id': p.get('id'),
                    'name': name,
                    'kv': kv,
                    'kv_all': clean_str(p.get('voltage_kv_all')),
                    'kv_label': p.get('voltage_class') or (f'{kv} kV' if kv else None),
                    'color': color,
                    'weight': round(weight, 2),
                    'planned': planned,
                    'ic': is_ic,
                    'ic_low': ic_low,
                    'km': num(p.get('length_km')) or num(p.get('length_km_ruptl')),
                    'region': region,
                    'system': clean_str(p.get('system')),
                    'source': clean_str(p.get('source_id')) or clean_str(p.get('source')),
                    'cod': clean_str(p.get('target_cod_year_ruptl')) or clean_str(p.get('target_cod_year')),
                    'match_tier': clean_str(p.get('match_tier')),
                    'ruptl_id': clean_str(p.get('ruptl_id')),
                    'status_ruptl': clean_str(p.get('status_ruptl')) or clean_str(p.get('status')),
                    'action_type': clean_str(p.get('action_type_ruptl')) or clean_str(p.get('action_type')),
                    'target_cod_year': clean_str(p.get('target_cod_year_ruptl')) or clean_str(p.get('target_cod_year')),
                    'circuit_from_name': clean_str(p.get('circuit_from_name')) or clean_str(p.get('from_name')),
                    'circuit_to_name': clean_str(p.get('circuit_to_name')) or clean_str(p.get('to_name')),
                    'from_id': clean_str(p.get('from_id')) or clean_str(p.get('circuit_from_id')),
                    'to_id': clean_str(p.get('to_id')) or clean_str(p.get('circuit_to_id')),
                    'from_bus': clean_str(p.get('from_bus')),
                    'to_bus': clean_str(p.get('to_bus')),
                    'osm_id': clean_str(p.get('osm_id')),
                    'source_page': clean_str(p.get('source_page')) or clean_str(p.get('source_page_ruptl')),
                    'source_table': clean_str(p.get('source_table')) or clean_str(p.get('source_table_ruptl')),
                    'interconnector_id': clean_str(p.get('interconnector_id')),
                    'technology': clean_str(p.get('technology')),
                    'geometry_confidence': clean_str(p.get('geometry_confidence')),
                    'geometry_source': clean_str(p.get('geometry_source')),
                    'source_url': clean_str(p.get('source_url')),
                },
            })

        # 2. Substations
        for f in (data.get('substations') or {}).get('features', []):
            coords = (f.get('geometry') or {}).get('coordinates') or []
            if len(coords) < 2:
                continue
            p = f.get('properties') or {}
            kv_raw_str = p.get('voltage') or p.get('voltage_kv_ruptl') or ''
            kvs = [snap_kv(k) for k in kv_values(kv_raw_str)]
            kv_max = max(kvs) if kvs else 0
            sub_feats.append({
                'type': 'Feature',
                'geometry': {'type': 'Point', 'coordinates': [rnd(coords[0]), rnd(coords[1])]},
                'properties': {
                    'id': p.get('id'),
                    'name': (p.get('name') or '').strip() or 'Gardu Induk',
                    'kv': str(kv_raw_str) or None,
                    'kv_max': kv_max,
                    'planned': p.get('match_tier') == 'PLANNED_RUPTL',
                    'mva': num(p.get('capacity_mva')) or num(p.get('capacity_mva_ruptl')),
                    'trafo_count': clean_str(p.get('trafo_count')),
                    'province': clean_str(p.get('province')),
                    'region': region,
                    'system': clean_str(p.get('system')),
                    'source': clean_str(p.get('source_id')) or clean_str(p.get('source')),
                    'source_table': clean_str(p.get('source_table')),
                    'source_page': clean_str(p.get('source_page')),
                    'match_source': clean_str(p.get('match_source')),
                    'match_tier': clean_str(p.get('match_tier')),
                    'ruptl_id': clean_str(p.get('ruptl_id')),
                    'status_ruptl': clean_str(p.get('status_ruptl')),
                    'action_type_ruptl': clean_str(p.get('action_type_ruptl')),
                    'target_cod_year': clean_str(p.get('target_cod_year_ruptl')) or clean_str(p.get('target_cod_year')),
                    'capacity_mva_ruptl': num(p.get('capacity_mva_ruptl')),
                    'voltage_kv_ruptl': clean_str(p.get('voltage_kv_ruptl')),
                },
            })

        # 3. Generators (collect RUPTL expansions on complexes + preserve all named/RUPTL PLTP units)
        complex_expansions = {}
        raw_gen_list = (data.get('generators') or {}).get('features', [])
        for f in raw_gen_list:
            p = f.get('properties') or {}
            tech = (p.get('type') or '').strip()
            if tech == 'PLTP' and p.get('is_hidden_by_complex') and (p.get('ruptl_id') or p.get('match_tier') == 'UNMATCHED_RUPTL'):
                parent_id = clean_str(p.get('complex_parent_id')) or clean_str(p.get('complex_id'))
                if parent_id:
                    complex_expansions.setdefault(parent_id, []).append({
                        'id': p.get('id'),
                        'ruptl_id': clean_str(p.get('ruptl_id')),
                        'name': (p.get('name') or '').strip() or 'Ekspansi PLTP',
                        'mw': num(p.get('capacity_mw_ruptl')) or num(p.get('capacity_mw')),
                        'status': clean_str(p.get('status_ruptl')) or clean_str(p.get('status')),
                        'cod': clean_str(p.get('target_cod_year_ruptl')) or clean_str(p.get('target_cod_year')) or clean_str(p.get('ruptl_cod')),
                        'developer': clean_str(p.get('developer')),
                        'source_page': clean_str(p.get('source_page_ruptl')) or clean_str(p.get('source_page')),
                        'source_table': clean_str(p.get('source_table_ruptl')) or clean_str(p.get('source_table')),
                    })

        for f in raw_gen_list:
            coords = (f.get('geometry') or {}).get('coordinates') or []
            if len(coords) < 2:
                continue
            p = f.get('properties') or {}
            tech = (p.get('type') or '').strip()
            group = TECH_GROUP.get(tech, 'other')
            raw_name = (p.get('name') or '').strip()
            mw = num(p.get('capacity_mw')) or num(p.get('capacity_mw_ruptl'))
            has_ruptl = bool(p.get('ruptl_id'))
            if p.get('is_hidden_by_complex'):
                if group != 'geothermal':
                    continue
                # Skip unnamed OSM footprints (wellpads/cooling towers) & rolled-up UNMATCHED_RUPTL children
                if not raw_name or raw_name == '(unnamed)' or p.get('match_tier') == 'UNMATCHED_RUPTL':
                    if p.get('id') != 'GEN-JMB-0021':
                        continue
            if group == 'geothermal' and mw is None and not has_ruptl:
                # Skip capacity-less auxiliary footprints (e.g. Medco wellpads 0127-0129, 0131)
                continue
            display_name = raw_name if raw_name and raw_name != '(unnamed)' else (f'{tech} (tanpa nama)' if tech else 'Pembangkit (tanpa nama)')
            cod = clean_str(p.get('target_cod_year_ruptl')) or clean_str(p.get('target_cod_year')) or clean_str(p.get('ruptl_cod'))
            planned = p.get('match_tier') == 'UNMATCHED_RUPTL'
            r_status = clean_str(p.get('status_ruptl')) or (clean_str(p.get('status')) if planned else None)
            pid = p.get('id')
            cpx_id = clean_str(p.get('complex_id'))
            exp_list = (complex_expansions.get(pid, []) + (complex_expansions.get(cpx_id, []) if p.get('is_complex_parent') else [])) if group == 'geothermal' else []
            # Deduplicate expansions by ruptl_id
            dedup_exp = []
            seen_exp = set()
            for item in exp_list:
                ek = item.get('ruptl_id') or item.get('id')
                if ek and ek not in seen_exp:
                    seen_exp.add(ek)
                    dedup_exp.append(item)
            gen_raw.append({
                'type': 'Feature',
                'geometry': {'type': 'Point', 'coordinates': [rnd(coords[0]), rnd(coords[1])]},
                'properties': {
                    'id': pid,
                    'name': display_name,
                    'tech': tech or None,
                    'fuel': group,
                    'letter': TECH_LETTER.get(tech, '?'),
                    'planned': planned,
                    'mw': mw,
                    'capacity_unit': clean_str(p.get('capacity_unit')) or ('MWp' if tech == 'PLTS' else 'MW'),
                    'cod': cod,
                    'target_cod_year': cod,
                    'province': clean_str(p.get('province')),
                    'region': region,
                    'system': clean_str(p.get('system')),
                    'status': clean_str(p.get('status')),
                    'role': clean_str(p.get('role')) or clean_str(p.get('role_ipm')) or 'Utility',
                    'operator': clean_str((p.get('operator') or '').replace(';', ', ')) or clean_str(p.get('developer')),
                    'developer': clean_str(p.get('developer')),
                    'method': clean_str(p.get('method')),
                    'source': clean_str(p.get('source_id')) or clean_str(p.get('source')),
                    'match_tier': clean_str(p.get('match_tier')),
                    'ruptl_id': clean_str(p.get('ruptl_id')),
                    'status_ruptl': r_status,
                    'capacity_mw_ruptl': num(p.get('capacity_mw_ruptl')),
                    'source_page': clean_str(p.get('source_page_ruptl')) or clean_str(p.get('source_page')),
                    'source_table': clean_str(p.get('source_table_ruptl')) or clean_str(p.get('source_table')),
                    'ruptl_expansions_json': json.dumps(dedup_exp, separators=(',', ':'), ensure_ascii=False) if dedup_exp else None,
                },
            })

    gen_feats = deduplicate_geothermal(gen_raw)
    pltp_connections = enrich_grid_connections(gen_feats, sub_feats, trm_feats)
    print('Transmission kV counts:', sorted(kv_counts.items()))
    return gen_feats, sub_feats, trm_feats, pltp_connections


def build_from_csv(gen_path, sub_path, trm_path):
    gen_raw = []
    for r in load_csv(gen_path):
        lat, lon = num(r['latitude']), num(r['longitude'])
        if lat is None or lon is None:
            continue
        tech = (r['technology'] or '').strip()
        fuel_raw = (r['fuel'] or '').split(';')[0].strip().lower()
        group = FUEL_GROUP.get(fuel_raw) or TECH_GROUP.get(tech) or 'other'
        name = (r['name'] or '').strip()
        gen_raw.append({
            'type': 'Feature',
            'geometry': {'type': 'Point', 'coordinates': [rnd(lon), rnd(lat)]},
            'properties': {
                'id': r['generator_id'],
                'name': name if name and name != '(unnamed)' else (f'{tech} (tanpa nama)' if tech else 'Pembangkit (tanpa nama)'),
                'tech': tech or None,
                'fuel': group,
                'letter': TECH_LETTER.get(tech, '?'),
                'planned': is_planned(r['generator_id']),
                'mw': num(r['capacity_mw']),
                'capacity_unit': 'MWp' if tech == 'PLTS' else 'MW',
                'province': r['province'] or None,
                'region': r['region'] or None,
                'system': r['power_system'] or None,
                'role': r['role'] or 'Utility',
                'operator': (r['operator'] or '').replace(';', ', ') or None,
                'source': r['source_name'] or None,
            },
        })

    sub_feats = []
    for r in load_csv(sub_path):
        lat, lon = num(r['latitude']), num(r['longitude'])
        if lat is None or lon is None:
            continue
        kvs = [snap_kv(k) for k in kv_values(r['voltage_kv'])]
        sub_feats.append({
            'type': 'Feature',
            'geometry': {'type': 'Point', 'coordinates': [rnd(lon), rnd(lat)]},
            'properties': {
                'id': r['substation_id'],
                'name': (r['name'] or '').strip() or 'Gardu Induk',
                'kv': r['voltage_kv'] or None,
                'kv_max': max(kvs) if kvs else 0,
                'planned': is_planned(r['substation_id']),
                'mva': num(r['capacity_mva']),
                'province': r['province'] or None,
                'region': r['region'] or None,
                'system': r['power_system'] or None,
                'source': r['source_name'] or None,
            },
        })

    trm_feats = []
    for r in load_csv(trm_path):
        coords = [num(r[k]) for k in ('from_longitude', 'from_latitude', 'to_longitude', 'to_latitude')]
        if any(c is None for c in coords):
            continue
        kvs = kv_values(r['voltage_kv'])
        kv = snap_kv(max(kvs)) if kvs else 0
        default_w = 3.0 if kv >= 500 else (2.5 if kv >= 275 else (1.8 if kv >= 150 else (1.2 if kv >= 70 else 1.5)))
        trm_feats.append({
            'type': 'Feature',
            'geometry': {'type': 'LineString', 'coordinates': [[rnd(coords[0]), rnd(coords[1])], [rnd(coords[2]), rnd(coords[3])]]},
            'properties': {
                'id': r['transmission_id'],
                'name': (r.get('name') or '').strip() or None,
                'kv': kv,
                'kv_label': f'{kv} kV' if kv else None,
                'color': VOLT_COLORS.get(kv, '#666666'),
                'weight': default_w,
                'planned': is_planned(r['transmission_id']),
                'ic': False,
                'ic_low': False,
                'km': num(r['length_km']),
                'region': r['region'] or None,
                'source': r['source_name'] or None,
                'cod': None,
            },
        })

    gen_feats = deduplicate_geothermal(gen_raw)
    pltp_connections = enrich_grid_connections(gen_feats, sub_feats, trm_feats)
    return gen_feats, sub_feats, trm_feats, pltp_connections


if __name__ == '__main__':
    os.makedirs(OUT_DIR, exist_ok=True)
    if len(sys.argv) == 1 or sys.argv[1] == '--from-web':
        gen_feats, sub_feats, trm_feats, pltp_connections = build_from_web()
    elif len(sys.argv) == 4:
        gen_feats, sub_feats, trm_feats, pltp_connections = build_from_csv(*sys.argv[1:4])
    else:
        sys.exit(__doc__)

    write('power-generators.geojson', gen_feats)
    write('power-substations.geojson', sub_feats)
    write('power-transmission.geojson', trm_feats)
    write('power-pltp-connections.geojson', pltp_connections)
