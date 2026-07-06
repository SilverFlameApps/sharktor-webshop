(function () {
    const THREE_URL = new URL('three.module.js', document.currentScript.src).href;
    const LABEL_WIDTH_MM = 205;
    const LABEL_HEIGHT_MM = 120;
    const CAN_RADIUS = 1;
    const CAN_CIRCUMFERENCE_UNITS = Math.PI * 2 * CAN_RADIUS;
    const LABEL_MM_TO_UNITS = CAN_CIRCUMFERENCE_UNITS / LABEL_WIDTH_MM;
    const LABEL_WRAP_ANGLE = Math.PI * 2 * 0.985;
    const LABEL_HEIGHT_UNITS = LABEL_HEIGHT_MM * LABEL_MM_TO_UNITS;

    const loadThree = () => import(THREE_URL);

    function curvedLabelGeometry(radius, height, angle, segmentsX, segmentsY) {
        const positions = [];
        const uvs = [];
        const indices = [];
        const start = -angle / 2;

        for (let y = 0; y <= segmentsY; y += 1) {
            const v = y / segmentsY;
            const py = (v - 0.5) * height;

            for (let x = 0; x <= segmentsX; x += 1) {
                const u = x / segmentsX;
                const theta = start + u * angle;
                positions.push(Math.sin(theta) * radius, py, Math.cos(theta) * radius);
                uvs.push(u, v);
            }
        }

        for (let y = 0; y < segmentsY; y += 1) {
            for (let x = 0; x < segmentsX; x += 1) {
                const a = y * (segmentsX + 1) + x;
                const b = a + 1;
                const c = a + segmentsX + 1;
                const d = c + 1;
                indices.push(a, c, b, b, c, d);
            }
        }

        return { positions, uvs, indices };
    }

    function initViewer(THREE, el) {
        const labelSrc = el.dataset.labelSrc;
        if (!labelSrc) {
            return;
        }

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 100);
        camera.position.set(0, 0.1, 8.2);

        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        el.appendChild(renderer.domElement);

        const can = new THREE.Group();
        scene.add(can);

        const bodyMaterial = new THREE.MeshStandardMaterial({
            color: 0xd9edf4,
            metalness: 0.18,
            roughness: 0.32
        });

        const rimMaterial = new THREE.MeshStandardMaterial({
            color: 0xb8cbd3,
            metalness: 0.65,
            roughness: 0.18
        });

        const body = new THREE.Mesh(
            new THREE.CylinderGeometry(CAN_RADIUS, CAN_RADIUS, 3.75, 96, 12, true),
            bodyMaterial
        );
        can.add(body);

        const top = new THREE.Mesh(new THREE.CylinderGeometry(0.94, 1, 0.16, 96), rimMaterial);
        top.position.y = 1.94;
        can.add(top);

        const bottom = new THREE.Mesh(new THREE.CylinderGeometry(1, 0.94, 0.14, 96), rimMaterial);
        bottom.position.y = -1.94;
        can.add(bottom);

        const lipTop = new THREE.Mesh(new THREE.TorusGeometry(0.92, 0.045, 12, 96), rimMaterial);
        lipTop.position.y = 2.04;
        lipTop.rotation.x = Math.PI / 2;
        can.add(lipTop);

        const lipBottom = new THREE.Mesh(new THREE.TorusGeometry(0.94, 0.035, 12, 96), rimMaterial);
        lipBottom.position.y = -2.02;
        lipBottom.rotation.x = Math.PI / 2;
        can.add(lipBottom);

        const texture = new THREE.TextureLoader().load(labelSrc, () => {
            const loading = el.querySelector('.sharktor-3d-can__loading');
            if (loading) {
                loading.remove();
            }
            render();
        });
        texture.colorSpace = THREE.SRGBColorSpace;
        texture.anisotropy = renderer.capabilities.getMaxAnisotropy();

        const labelData = curvedLabelGeometry(CAN_RADIUS + 0.012, LABEL_HEIGHT_UNITS, LABEL_WRAP_ANGLE, 96, 12);
        const labelGeometry = new THREE.BufferGeometry();
        labelGeometry.setAttribute('position', new THREE.Float32BufferAttribute(labelData.positions, 3));
        labelGeometry.setAttribute('uv', new THREE.Float32BufferAttribute(labelData.uvs, 2));
        labelGeometry.setIndex(labelData.indices);
        labelGeometry.computeVertexNormals();

        const label = new THREE.Mesh(
            labelGeometry,
            new THREE.MeshBasicMaterial({
                map: texture,
                side: THREE.DoubleSide,
                transparent: true
            })
        );
        can.add(label);

        const key = new THREE.DirectionalLight(0xffffff, 2.2);
        key.position.set(3.5, 4, 5);
        scene.add(key);
        scene.add(new THREE.AmbientLight(0xffffff, 1.25));

        let rotationY = -0.35;
        let targetRotationY = -0.35;
        let dragging = false;
        let lastX = 0;
        let autoRotatePausedUntil = 0;

        const resize = () => {
            const rect = el.getBoundingClientRect();
            const width = Math.max(240, rect.width);
            const height = Math.max(300, rect.height);
            camera.aspect = width / height;
            camera.updateProjectionMatrix();
            renderer.setSize(width, height, false);
            render();
        };

        const render = () => {
            renderer.render(scene, camera);
        };

        const animate = () => {
            if (!dragging && Date.now() > autoRotatePausedUntil) {
                targetRotationY += 0.004;
            }
            rotationY += (targetRotationY - rotationY) * 0.08;
            can.rotation.y = rotationY;
            can.rotation.x = -0.04;
            render();
            requestAnimationFrame(animate);
        };

        el.addEventListener('pointerdown', (event) => {
            dragging = true;
            autoRotatePausedUntil = Number.POSITIVE_INFINITY;
            lastX = event.clientX;
            el.setPointerCapture(event.pointerId);
        });

        el.addEventListener('pointermove', (event) => {
            if (!dragging) {
                return;
            }
            targetRotationY += (event.clientX - lastX) * 0.01;
            lastX = event.clientX;
        });

        el.addEventListener('pointerup', (event) => {
            dragging = false;
            autoRotatePausedUntil = Date.now() + 5000;
            el.releasePointerCapture(event.pointerId);
        });

        window.addEventListener('resize', resize);
        resize();
        animate();
    }

    async function boot() {
        const template = document.getElementById('sharktor-3d-can-template');
        if (template && !document.querySelector('[data-sharktor-can]')) {
            const viewer = template.content.firstElementChild.cloneNode(true);
            const product = document.querySelector('.single-product div.product') ||
                document.querySelector('main .product') ||
                document.querySelector('main');
            const summary = product?.querySelector('.summary.entry-summary') ||
                document.querySelector('.summary.entry-summary');
            const target = document.querySelector('.woocommerce-product-gallery') ||
                document.querySelector('.wp-block-woocommerce-product-image-gallery') ||
                document.querySelector('.wp-block-post-featured-image') ||
                document.querySelector('main');
            const topProductRow = target?.closest('.wp-block-columns') ||
                target?.closest('.wp-block-group') ||
                null;
            const tabs = document.querySelector('.woocommerce-tabs');
            const layout = document.createElement('section');
            layout.className = 'sharktor-3d-can-layout alignwide';
            layout.appendChild(viewer);

            if (tabs) {
                layout.appendChild(tabs);
            }

            if (topProductRow && topProductRow.parentNode) {
                topProductRow.parentNode.insertBefore(layout, topProductRow.nextSibling);
            } else if (summary && summary.parentNode) {
                summary.parentNode.insertBefore(layout, summary.nextSibling);
            } else if (target && target.parentNode) {
                target.parentNode.insertBefore(layout, target.nextSibling);
            }
        }

        const viewers = Array.from(document.querySelectorAll('[data-sharktor-can]'));
        if (!viewers.length) {
            return;
        }

        try {
            const THREE = await loadThree();
            viewers.forEach((viewer) => initViewer(THREE, viewer));
        } catch (error) {
            viewers.forEach((viewer) => {
                const loading = viewer.querySelector('.sharktor-3d-can__loading');
                if (loading) {
                    loading.textContent = '3D preview unavailable';
                }
            });
            console.error(error);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
}());
