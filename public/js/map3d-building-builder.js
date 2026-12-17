(function (global) {
    'use strict';

    const facadeTexCache = new Map();
    let roofTexCache = null;

    function getFacadeTexture(style, floors) {
        const key = `${style}:${floors}`;
        if (facadeTexCache.has(key)) return facadeTexCache.get(key);

        const w = 256;
        const floorPx = 64;
        const h = Math.max(128, floors * floorPx);
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');

        const isModern = style === 'modern';
        const wallColor = isModern ? '#dfe4ea' : '#ebe4d8';
        const groundColor = isModern ? '#2b303a' : '#3d4149';
        const trimColor = isModern ? '#94a3b8' : '#cfc6b6';
        const winBg = isModern ? '#1e293b' : '#2f3742';
        const winFrame = isModern ? '#cbd5e1' : '#f5f1ea';

        // Fill upper wall
        ctx.fillStyle = wallColor;
        ctx.fillRect(0, 0, w, h);

        // Ground floor (bottom of texture => y from h - floorPx to h)
        const gy = h - floorPx;
        ctx.fillStyle = groundColor;
        ctx.fillRect(0, gy, w, floorPx);

        // Cornice between ground floor and 2nd floor
        ctx.fillStyle = trimColor;
        ctx.fillRect(0, gy - 4, w, 5);
        // Top cornice under roof
        ctx.fillRect(0, 0, w, 5);

        // Ground floor storefront/arcade openings (2 bays per 256px)
        const bays = 2;
        const bayW = w / bays;
        for (let b = 0; b < bays; b++) {
            const bx = b * bayW;
            ctx.fillStyle = '#181c24';
            ctx.fillRect(bx + 18, gy + 12, bayW - 36, floorPx - 14);
            ctx.strokeStyle = isModern ? '#64748b' : '#948b7c';
            ctx.lineWidth = 2;
            ctx.strokeRect(bx + 18, gy + 12, bayW - 36, floorPx - 14);
            // Vertical mullion
            ctx.fillStyle = isModern ? '#475569' : '#6b655c';
            ctx.fillRect(bx + bayW / 2 - 1, gy + 12, 2, floorPx - 14);
        }

        // Upper floors (f = 1 .. floors - 1 from bottom)
        for (let f = 1; f < floors; f++) {
            const fy = h - (f + 1) * floorPx;
            // Subtle floor divider line
            ctx.fillStyle = trimColor;
            ctx.fillRect(0, fy + floorPx - 2, w, 2);

            for (let b = 0; b < bays; b++) {
                const bx = b * bayW;
                const wx = bx + 22;
                const wy = fy + 14;
                const ww = bayW - 44;
                const wh = floorPx - 26;

                ctx.fillStyle = winFrame;
                ctx.fillRect(wx - 2, wy - 2, ww + 4, wh + 4);
                ctx.fillStyle = winBg;
                ctx.fillRect(wx, wy, ww, wh);
                // Window cross mullions
                ctx.fillStyle = winFrame;
                ctx.fillRect(wx + ww / 2 - 1, wy, 2, wh);
                ctx.fillRect(wx, wy + wh * 0.45, ww, 2);
                // Sill
                ctx.fillStyle = trimColor;
                ctx.fillRect(wx - 4, wy + wh + 2, ww + 8, 3);
            }
        }

        const tex = new THREE.CanvasTexture(canvas);
        tex.wrapS = THREE.RepeatWrapping;
        tex.wrapT = THREE.ClampToEdgeWrapping;
        tex.anisotropy = 4;
        facadeTexCache.set(key, tex);
        return tex;
    }

    function getRoofTexture() {
        if (roofTexCache) return roofTexCache;

        const w = 256;
        const h = 128;
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');

        // Light neutral base so MeshLambertMaterial.color tints cleanly
        ctx.fillStyle = '#e2e8f0';
        ctx.fillRect(0, 0, w, h);

        // Vertical standing-seam / tile ribs
        for (let x = 0; x < w; x += 16) {
            ctx.fillStyle = 'rgba(15, 23, 42, 0.16)';
            ctx.fillRect(x, 0, 2, h);
        }
        // Horizontal tile courses
        for (let y = 0; y < h; y += 24) {
            ctx.fillStyle = 'rgba(15, 23, 42, 0.08)';
            ctx.fillRect(0, y, w, 2);
        }
        // Dormer attic windows (2 per repeat)
        for (let b = 0; b < 2; b++) {
            const dx = b * 128 + 48;
            ctx.fillStyle = '#cbd5e1';
            ctx.fillRect(dx - 3, 36, 38, 48);
            ctx.fillStyle = '#1e293b';
            ctx.fillRect(dx, 40, 32, 40);
            ctx.fillStyle = '#e2e8f0';
            ctx.fillRect(dx + 15, 40, 2, 40);
        }

        const tex = new THREE.CanvasTexture(canvas);
        tex.wrapS = THREE.RepeatWrapping;
        tex.wrapT = THREE.ClampToEdgeWrapping;
        tex.anisotropy = 4;
        roofTexCache = tex;
        return tex;
    }

    function pushQuad(pos, uvs, a, b, c, d, u0, u1, v0, v1) {
        pos.push(
            a[0], a[1], a[2], b[0], b[1], b[2], c[0], c[1], c[2],
            a[0], a[1], a[2], c[0], c[1], c[2], d[0], d[1], d[2]
        );
        uvs.push(
            u0, v0, u1, v0, u1, v1,
            u0, v0, u1, v1, u0, v1
        );
    }

    function buildBuildingGeometries(points, oLng, oLat, mPerLng, mPerLat, floors, totalHeight, originMerc, meterScale) {
        const useMerc = Boolean(originMerc && meterScale && global.maplibregl?.MercatorCoordinate);
        const pts = points.map(pt => {
            if (useMerc) {
                const mc = global.maplibregl.MercatorCoordinate.fromLngLat([Number(pt[0]), Number(pt[1])], 0);
                return [
                    (mc.x - originMerc.x) / meterScale,
                    -(mc.y - originMerc.y) / meterScale,
                ];
            }
            return [
                (Number(pt[0]) - oLng) * mPerLng,
                (Number(pt[1]) - oLat) * mPerLat,
            ];
        });

        // Compute centroid for Mansard roof inset
        let cx = 0, cy = 0;
        pts.forEach(p => { cx += p[0]; cy += p[1]; });
        cx /= pts.length;
        cy /= pts.length;

        const roofH = Math.min(2.8, Math.max(1.4, totalHeight * 0.16));
        const bodyH = Math.max(2.5, totalHeight - roofH);
        const insetScale = 0.72;

        const wallPos = [];
        const wallUvs = [];
        const roofPos = [];
        const roofUvs = [];

        const topShape = new THREE.Shape();
        const roofTopPts = pts.map((p, idx) => {
            const tx = cx + (p[0] - cx) * insetScale;
            const ty = cy + (p[1] - cy) * insetScale;
            if (idx === 0) topShape.moveTo(tx, ty);
            else topShape.lineTo(tx, ty);
            return [tx, ty];
        });
        topShape.closePath();

        for (let i = 0; i < pts.length; i++) {
            const p0 = pts[i];
            const p1 = pts[(i + 1) % pts.length];
            const t0 = roofTopPts[i];
            const t1 = roofTopPts[(i + 1) % pts.length];

            const edgeLen = Math.hypot(p1[0] - p0[0], p1[1] - p0[1]);
            const uRep = Math.max(1, Math.round(edgeLen / 3.2));

            // Wall quad
            pushQuad(
                wallPos, wallUvs,
                [p0[0], p0[1], 0],
                [p1[0], p1[1], 0],
                [p1[0], p1[1], bodyH],
                [p0[0], p0[1], bodyH],
                0, uRep, 0, 1
            );

            // Sloped Mansard roof quad
            pushQuad(
                roofPos, roofUvs,
                [p0[0], p0[1], bodyH],
                [p1[0], p1[1], bodyH],
                [t1[0], t1[1], bodyH + roofH],
                [t0[0], t0[1], bodyH + roofH],
                0, uRep, 0, 1
            );
        }

        const wallGeo = new THREE.BufferGeometry();
        wallGeo.setAttribute('position', new THREE.Float32BufferAttribute(wallPos, 3));
        wallGeo.setAttribute('uv', new THREE.Float32BufferAttribute(wallUvs, 2));
        wallGeo.computeVertexNormals();

        const roofSlopeGeo = new THREE.BufferGeometry();
        roofSlopeGeo.setAttribute('position', new THREE.Float32BufferAttribute(roofPos, 3));
        roofSlopeGeo.setAttribute('uv', new THREE.Float32BufferAttribute(roofUvs, 2));
        roofSlopeGeo.computeVertexNormals();

        const roofCapGeo = new THREE.ShapeGeometry(topShape);
        roofCapGeo.translate(0, 0, bodyH + roofH);

        return { wallGeo, roofSlopeGeo, roofCapGeo };
    }

    function applyNaturalMapTheme(map) {
        if (!map || !map.getStyle()) return;
        const layers = map.getStyle().layers || [];
        layers.forEach(layer => {
            const id = (layer.id || '').toLowerCase();
            const type = layer.type;
            try {
                if (type === 'background') {
                    map.setPaintProperty(layer.id, 'background-color', '#3d4a26');
                } else if (type === 'fill') {
                    if (id.includes('water') || id.includes('river') || id.includes('lake')) {
                        map.setPaintProperty(layer.id, 'fill-color', '#2f636e');
                    } else if (id.includes('park') || id.includes('wood') || id.includes('grass') || id.includes('landcover') || id.includes('landuse')) {
                        map.setPaintProperty(layer.id, 'fill-color', '#344120');
                        map.setPaintProperty(layer.id, 'fill-opacity', 0.85);
                    } else if (id.includes('building')) {
                        map.setPaintProperty(layer.id, 'fill-color', '#475569');
                        map.setPaintProperty(layer.id, 'fill-opacity', 0.35);
                    } else if (id.includes('aeroway')) {
                        map.setPaintProperty(layer.id, 'fill-color', '#3d4a26');
                    }
                } else if (type === 'line') {
                    if (id.includes('water') || id.includes('river')) {
                        map.setPaintProperty(layer.id, 'line-color', '#2f636e');
                    } else if (id.includes('road') || id.includes('highway') || id.includes('street') || id.includes('bridge') || id.includes('tunnel') || id.includes('path')) {
                        map.setPaintProperty(layer.id, 'line-color', id.includes('casing') ? '#2b3324' : '#586352');
                    } else if (id.includes('rail')) {
                        map.setPaintProperty(layer.id, 'line-color', '#475569');
                    }
                } else if (type === 'symbol') {
                    if (map.getPaintProperty(layer.id, 'text-color') !== undefined) {
                        map.setPaintProperty(layer.id, 'text-color', '#e2e8f0');
                        map.setPaintProperty(layer.id, 'text-halo-color', '#1f2918');
                        map.setPaintProperty(layer.id, 'text-halo-width', 1.4);
                    }
                }
            } catch (e) {
                // Ignore unsupported paint properties on specific layers
            }
        });
    }

    global.Map3DBuildingBuilder = {
        getFacadeTexture,
        getRoofTexture,
        buildBuildingGeometries,
        applyNaturalMapTheme,
    };
})(window);
