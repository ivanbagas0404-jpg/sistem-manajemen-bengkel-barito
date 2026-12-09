/**
 * AUTO BARITO GARAGE — AAA GAME-GRADE 3D GARAGE SHOWROOM ENGINE (V8.3)
 * - Full Double-Wall Extraction (Outer + Inner Lining Lift Together — Zero Leftover White Walls)
 * - Unobstructed Engine Bay Reveal (Turbo Diesel / Gasoline / Hybrid / NA + Spinning Cooling Fans)
 * - Unobstructed RHD Cabin & 3-Row Trunk Interior Reveal (Dashboard, Steering Wheel, Console & Two-Tone Seats)
 * - Full Bumper, Side Skirt, Door & Body Clearcoat Painting
 * - In-Place Local-Space Wheel Material Grouping (Zero Wheel Displacement)
 */
(function () {
    "use strict";

    const state = {
        initialized: false,
        renderer: null,
        scene: null,
        camera: null,
        vehicleGroup: null,
        pivots: {
            hood: null,
            doorFL: null,
            doorFR: null,
            doorRL: null,
            doorRR: null,
            trunk: null,
        },
        angles: {
            hood: 0,
            doors: 0,
            trunk: 0,
        },
        hoodOpen: false,
        doorsOpen: false,
        trunkOpen: false,

        glbEngineGroup: null,
        interiorGroup: null,
        trunkInteriorGroup: null,
        chassisGroup: null,
        plateGroup: null,
        engineBlockGroup: null,
        fanMeshes: [],
        engineMountInfo: null,
        isGlbModel: false,
        modelBounds: null,
        paintableMeshes: [],
        bodyMaterials: [],
        rimMaterials: [],
        tireMaterials: [],
        glassMaterials: [],
        frontLampMaterials: [],
        rearLampMaterials: [],
        headlightMeshes: [],
        lightGlowGroup: null,
        turntableRing: null,
        autoSpin: true,
        lightsOn: true,
        xrayOn: false,
        rotY: 0.65,
        rotX: 0.22,
        targetRotY: 0.65,
        targetRotX: 0.22,
        zoom: 5.8,
        targetZoom: 5.8,
        isDragging: false,
        lastX: 0,
        lastY: 0,
        currentVehicle: null,
        activeColorName: "Putih Solid (Super White)",
        activePaintZone: "ALL",
        zoneColors: {
            HOOD: "#F8FAFC",
            ROOF: "#F8FAFC",
            BUMPERS: "#F8FAFC",
            SIDES: "#F8FAFC",
            ACCENTS: "#F8FAFC",
        },
        zoneColorNames: {
            HOOD: "Putih Solid (Super White)",
            ROOF: "Putih Solid (Super White)",
            BUMPERS: "Putih Solid (Super White)",
            SIDES: "Putih Solid (Super White)",
            ACCENTS: "Putih Solid (Super White)",
        },
        activeVelgStyle: "OEM_TWO_TONE",
        activeEngineLayout: "INLINE_4_NA",
        sharedModelUrls: {},
    };

    const ZONE_LABELS = {
        ALL: "Full Body",
        HOOD: "Kap Mesin",
        ROOF: "Atap & Pilar",
        BUMPERS: "Bumper Depan/Belakang",
        SIDES: "Pintu & Fender",
        ACCENTS: "Spion & Bodykit",
    };

    const SMART_VEHICLE_CATALOG = [
        {
            slug: "fortuner",
            familyKeys: ["fortuner"],
            keys: ["fortuner", "gr sport", "vrz", "trd", "gun156", "gun165"],
            label: "TOYOTA Fortuner 2.8 GR Sport / VRZ",
            archetype: "SUV",
            engineLayout: "INLINE_4_TURBO_DIESEL",
            chassis: "GUN156 / GUN165",
        },
        {
            slug: "pajero-sport",
            familyKeys: ["pajero"],
            keys: ["pajero", "dakar", "montero", "4n15", "kr1w", "ks1w"],
            label: "MITSUBISHI Pajero Sport Dakar",
            archetype: "SUV",
            engineLayout: "INLINE_4_TURBO_DIESEL",
            chassis: "KR1W / KS1W",
        },
        {
            slug: "innova-zenix",
            familyKeys: ["zenix"],
            keys: ["zenix", "magh10", "innova hybrid"],
            label: "TOYOTA Kijang Innova Zenix Hybrid",
            archetype: "MPV",
            engineLayout: "HYBRID_EV",
            chassis: "MAGH10",
        },
        {
            slug: "innova-reborn",
            familyKeys: ["innova"],
            keys: ["innova", "reborn", "kijang", "2gd", "gun142"],
            label: "TOYOTA Kijang Innova Reborn",
            archetype: "MPV",
            engineLayout: "INLINE_4_TURBO_DIESEL",
            chassis: "GUN142 / TGN140",
        },
        {
            slug: "avanza",
            familyKeys: ["avanza", "veloz", "xenia"],
            keys: ["avanza", "veloz", "xenia", "w100", "w101"],
            label: "TOYOTA Avanza / Veloz",
            archetype: "MPV",
            engineLayout: "INLINE_4_NA",
            chassis: "W100 / W101",
        },
        {
            slug: "xpander",
            familyKeys: ["xpander"],
            keys: ["xpander", "nc1w"],
            label: "MITSUBISHI Xpander / Cross",
            archetype: "MPV",
            engineLayout: "INLINE_4_NA",
            chassis: "NC1W",
        },
        {
            slug: "jazz-gk5",
            familyKeys: ["jazz", "gk5", "ge8"],
            keys: ["jazz", "gk5", "ge8", "gd3", "fit"],
            label: "HONDA Jazz RS GK5",
            archetype: "HATCHBACK",
            engineLayout: "INLINE_4_NA",
            chassis: "GK5",
        },
        {
            slug: "brio",
            familyKeys: ["brio"],
            keys: ["brio", "satya", "dd1"],
            label: "HONDA Brio RS / Satya",
            archetype: "HATCHBACK",
            engineLayout: "INLINE_4_NA",
            chassis: "DD1",
        },
        {
            slug: "civic",
            familyKeys: ["civic"],
            keys: ["civic", "fe1", "fc1", "fk8", "type r"],
            label: "HONDA Civic RS Turbo",
            archetype: "SEDAN",
            engineLayout: "INLINE_4_TURBO_GAS",
            chassis: "FE1 / FC1",
        },
        {
            slug: "hilux",
            familyKeys: ["hilux", "triton"],
            keys: ["hilux", "triton", "gun125", "double cabin"],
            label: "TOYOTA Hilux / Pick-Up 4x4",
            archetype: "PICKUP",
            engineLayout: "INLINE_4_TURBO_DIESEL",
            chassis: "GUN125",
        },
        {
            slug: "vario",
            familyKeys: ["vario"],
            keys: ["vario", "k2s", "k60"],
            label: "HONDA Vario 125 / 160",
            archetype: "MOTO_MATIC",
            engineLayout: "MOTO_SINGLE",
            chassis: "K2S",
        },
        {
            slug: "nmax",
            familyKeys: ["nmax", "aerox", "pcx"],
            keys: ["nmax", "aerox", "pcx", "b6h"],
            label: "YAMAHA NMAX / Maxi Scooter",
            archetype: "MOTO_MATIC",
            engineLayout: "MOTO_SINGLE",
            chassis: "B6H",
        },
        {
            slug: "scoopy",
            familyKeys: ["scoopy", "beat", "vespa"],
            keys: ["scoopy", "beat", "vespa", "k2f"],
            label: "HONDA Scoopy / Matic",
            archetype: "MOTO_MATIC",
            engineLayout: "MOTO_SINGLE",
            chassis: "K2F",
        },
    ];

    const COLOR_KEYWORD_MAP = [
        { keys: ["putih", "white", "mutiara", "pearl"], hex: "#F8FAFC" },
        {
            keys: [
                "hitam",
                "black",
                "attitude",
                "onyx",
                "gelap",
                "karbon",
                "carbon",
            ],
            hex: "#11151C",
        },
        { keys: ["silver", "perak", "platinum"], hex: "#CBD5E1" },
        {
            keys: ["abu", "grey", "gray", "gunmetal", "titanium", "dark grey"],
            hex: "#475569",
        },
        {
            keys: ["merah", "red", "mica", "maroon", "crimson", "rallye"],
            hex: "#DC2626",
        },
        {
            keys: ["biru", "blue", "navy", "cyan", "cobalt", "sonic"],
            hex: "#2563EB",
        },
        {
            keys: ["hijau", "green", "army", "olive", "emerald"],
            hex: "#16A34A",
        },
        { keys: ["kuning", "yellow", "lemon", "phoenix"], hex: "#EAB308" },
        {
            keys: ["emas", "gold", "champagne", "cream", "beige", "ivory"],
            hex: "#D97706",
        },
        { keys: ["oranye", "orange", "tembaga", "copper"], hex: "#EA580C" },
        {
            keys: ["cokelat", "coklat", "brown", "bronze", "phantom", "mocha"],
            hex: "#78350F",
        },
        { keys: ["ungu", "purple", "violet", "magenta"], hex: "#7C3AED" },
        { keys: ["pink", "merah muda", "rose"], hex: "#EC4899" },
    ];

    const VELG_PRESETS = {
        OEM_TWO_TONE: { color: 0xe2e8f0, metalness: 0.85, roughness: 0.18 },
        GR_GLOSS_BLACK: { color: 0x0f172a, metalness: 0.72, roughness: 0.16 },
        OFFROAD_MATTE: { color: 0x27272a, metalness: 0.45, roughness: 0.45 },
        RACING_BRONZE: { color: 0xb45309, metalness: 0.82, roughness: 0.22 },
        CHROME_LUXURY: { color: 0xffffff, metalness: 0.95, roughness: 0.08 },
    };

    function parseHexColor(cssColor) {
        if (!cssColor || typeof cssColor !== "string") return "#F8FAFC";
        const match = cssColor.match(/#[0-9A-Fa-f]{6}/);
        return match ? match[0] : "#F8FAFC";
    }

    function resolveColorHex(colorName) {
        const q = String(colorName || "")
            .trim()
            .toLowerCase();
        if (!q) return "#F8FAFC";
        if (q.startsWith("#") && q.length >= 7) return q.slice(0, 7);

        for (const entry of COLOR_KEYWORD_MAP) {
            if (entry.keys.some((k) => q.includes(k))) {
                return entry.hex;
            }
        }

        if (Array.isArray(window.PAINT_SWATCHES)) {
            const exact = window.PAINT_SWATCHES.find(
                (s) => s.name.toLowerCase() === q,
            );
            if (exact) return parseHexColor(exact.hex);
        }
        return "#F8FAFC";
    }

    function slugifyModel(vehicle) {
        if (vehicle?.model_slug) return vehicle.model_slug;
        const raw =
            `${vehicle?.brand || ""} ${vehicle?.model || ""} ${vehicle?.title || ""}`.toLowerCase();
        for (const item of SMART_VEHICLE_CATALOG) {
            if (item.familyKeys.some((k) => raw.includes(k))) {
                return item.slug;
            }
        }
        return (
            raw.replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "") || "default"
        );
    }

    function getOwnTag(obj) {
        const parts = [];
        if (obj.name) parts.push(obj.name);
        if (obj.material) {
            const mats = Array.isArray(obj.material)
                ? obj.material
                : [obj.material];
            mats.forEach((m) => {
                if (m?.name) parts.push(m.name);
            });
        }
        return parts.join(" ").toLowerCase();
    }

    function detectVehicleFromGlb(fileName, gltfScene, sizeVec) {
        const tokens = [String(fileName || "").toLowerCase()];
        if (gltfScene) {
            gltfScene.traverse((obj) => {
                if (obj.name) tokens.push(obj.name.toLowerCase());
                if (obj.material) {
                    const mats = Array.isArray(obj.material)
                        ? obj.material
                        : [obj.material];
                    mats.forEach((m) => {
                        if (m?.name) tokens.push(m.name.toLowerCase());
                    });
                }
            });
        }
        const corpus = tokens.join(" ");

        for (const item of SMART_VEHICLE_CATALOG) {
            if (item.keys.some((k) => corpus.includes(k))) {
                return item;
            }
        }

        if (sizeVec) {
            const ratioH = sizeVec.y / (sizeVec.z || 1);
            if (sizeVec.x < 1.1) {
                return {
                    slug: "motor-custom",
                    familyKeys: ["motor"],
                    label: "Motor Roda 2 (Terdeteksi Dimensi 3D)",
                    archetype: "MOTO_MATIC",
                    engineLayout: "MOTO_SINGLE",
                    chassis: "2W-OEM",
                };
            }
            if (ratioH > 0.38) {
                return {
                    slug: "suv-mpv-custom",
                    familyKeys: ["suv", "mpv"],
                    label: "SUV / MPV High-Body (Terdeteksi Dimensi 3D)",
                    archetype: "SUV",
                    engineLayout: "INLINE_4_TURBO_DIESEL",
                    chassis: "LADDER-FRAME",
                };
            }
        }

        return null;
    }

    function propagateGlbToMatchingFleet(detectedItem, blobOrUrl) {
        if (!detectedItem || !blobOrUrl) return 0;
        state.sharedModelUrls[detectedItem.slug] = blobOrUrl;

        let updatedCount = 0;
        const cards = document.querySelectorAll(".sr-deck-card");
        cards.forEach((card) => {
            try {
                const vData = JSON.parse(card.dataset.vehicle || "{}");
                const vText =
                    `${vData.brand || ""} ${vData.model || ""} ${vData.title || ""} ${vData.model_slug || ""}`.toLowerCase();
                const isMatch =
                    vData.model_slug === detectedItem.slug ||
                    detectedItem.familyKeys.some((k) => vText.includes(k)) ||
                    (state.currentVehicle &&
                        vData.id === state.currentVehicle.id);

                if (isMatch) {
                    vData.model_slug = detectedItem.slug;
                    vData.model_3d_url = blobOrUrl;
                    card.dataset.vehicle = JSON.stringify(vData);
                    updatedCount++;
                }
            } catch (e) {
                // ignore
            }
        });
        return updatedCount;
    }

    function resolveBodyArchetype(vehicle) {
        const roda = Number(vehicle?.roda || 4);
        if (roda === 2) {
            const mRaw =
                `${vehicle?.body_type || ""} ${vehicle?.model || ""} ${vehicle?.title || ""}`.toLowerCase();
            if (
                mRaw.includes("sport") ||
                mRaw.includes("cbr") ||
                mRaw.includes("ninja") ||
                mRaw.includes("zx") ||
                mRaw.includes("r15") ||
                mRaw.includes("r25")
            ) {
                return "MOTO_SPORT";
            }
            return "MOTO_MATIC";
        }
        const raw =
            `${vehicle?.model || ""} ${vehicle?.title || ""} ${vehicle?.body_type || ""}`.toLowerCase();
        if (
            raw.includes("fortuner") ||
            raw.includes("pajero") ||
            raw.includes("rush") ||
            raw.includes("terios") ||
            raw.includes("cr-v") ||
            raw.includes("hr-v") ||
            raw.includes("suv") ||
            raw.includes("jimny") ||
            raw.includes("palisade")
        )
            return "SUV";
        if (
            raw.includes("innova") ||
            raw.includes("avanza") ||
            raw.includes("veloz") ||
            raw.includes("xpander") ||
            raw.includes("ertiga") ||
            raw.includes("alphard") ||
            raw.includes("mpv")
        )
            return "MPV";
        if (
            raw.includes("hilux") ||
            raw.includes("triton") ||
            raw.includes("l300") ||
            raw.includes("carry") ||
            raw.includes("pick")
        )
            return "PICKUP";
        if (
            raw.includes("jazz") ||
            raw.includes("gk5") ||
            raw.includes("ge8") ||
            raw.includes("gd3") ||
            raw.includes("brio") ||
            raw.includes("yaris") ||
            raw.includes("agya") ||
            raw.includes("hatch") ||
            raw.includes("lcgc")
        )
            return "HATCHBACK";
        return "SEDAN";
    }

    function inferEngineLayoutFromVehicle(vehicle) {
        if (vehicle?.engine_layout) return vehicle.engine_layout;
        const roda = Number(vehicle?.roda || 4);
        const spec =
            `${vehicle?.engine_code || ""} ${vehicle?.fuel_type || ""} ${vehicle?.model || ""} ${vehicle?.title || ""}`.toLowerCase();
        if (roda === 2) {
            return spec.includes("250") ||
                spec.includes("600") ||
                spec.includes("1000") ||
                spec.includes("sport") ||
                spec.includes("cbr") ||
                spec.includes("ninja")
                ? "MOTO_SPORT"
                : "MOTO_SINGLE";
        }
        if (
            spec.includes("hybrid") ||
            spec.includes("zenix") ||
            spec.includes("ev") ||
            spec.includes("listrik")
        )
            return "HYBRID_EV";
        if (
            spec.includes("diesel") ||
            spec.includes("solar") ||
            spec.includes("1gd") ||
            spec.includes("2gd") ||
            spec.includes("2kd") ||
            spec.includes("4n15") ||
            spec.includes("4d56") ||
            spec.includes("fortuner") ||
            spec.includes("pajero")
        ) {
            return "INLINE_4_TURBO_DIESEL";
        }
        if (
            spec.includes("turbo") ||
            spec.includes("l15b") ||
            spec.includes("civic")
        )
            return "INLINE_4_TURBO_GAS";
        return "INLINE_4_NA";
    }

    function createStudioEnvMap(THREE, renderer) {
        const pmrem = new THREE.PMREMGenerator(renderer);
        const envScene = new THREE.Scene();
        envScene.background = new THREE.Color(0x0f172a);

        const studioDome = new THREE.Mesh(
            new THREE.CylinderGeometry(10, 10, 10, 64, 1, true),
            new THREE.MeshBasicMaterial({
                color: 0x334155,
                side: THREE.BackSide,
            }),
        );
        envScene.add(studioDome);

        const horizonRing = new THREE.Mesh(
            new THREE.CylinderGeometry(9.85, 9.85, 0.28, 64, 1, true),
            new THREE.MeshBasicMaterial({
                color: 0xf8fafc,
                side: THREE.BackSide,
            }),
        );
        horizonRing.position.y = 0.85;
        envScene.add(horizonRing);

        [-2.5, 2.5].forEach((x) => {
            const strip = new THREE.Mesh(
                new THREE.PlaneGeometry(0.55, 8.0),
                new THREE.MeshBasicMaterial({ color: 0xffffff }),
            );
            strip.position.set(x, 4.9, 0);
            strip.rotation.x = Math.PI / 2;
            envScene.add(strip);
        });

        const envRT = pmrem.fromScene(envScene, 0.04);
        pmrem.dispose();
        return envRT.texture;
    }

    function createContactShadowMesh(THREE, width, length) {
        const canvas = document.createElement("canvas");
        canvas.width = 256;
        canvas.height = 512;
        const ctx = canvas.getContext("2d");

        ctx.clearRect(0, 0, 256, 512);
        ctx.save();
        ctx.translate(128, 256);
        ctx.scale(0.88, 1.75);
        const grad = ctx.createRadialGradient(0, 0, 25, 0, 0, 128);
        grad.addColorStop(0, "rgba(0, 0, 0, 0.94)");
        grad.addColorStop(0.55, "rgba(2, 6, 23, 0.75)");
        grad.addColorStop(0.82, "rgba(2, 6, 23, 0.28)");
        grad.addColorStop(1, "rgba(2, 6, 23, 0)");
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(0, 0, 128, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();

        const tex = new THREE.CanvasTexture(canvas);
        const geo = new THREE.PlaneGeometry(width * 1.32, length * 1.18);
        geo.rotateX(-Math.PI / 2);
        const mat = new THREE.MeshBasicMaterial({
            map: tex,
            transparent: true,
            depthWrite: false,
            opacity: 0.92,
        });
        const mesh = new THREE.Mesh(geo, mat);
        mesh.position.y = 0.004;
        return mesh;
    }

    function applyInPlaceWheelMaterials(THREE, mesh, ownTag) {
        const geo = mesh.geometry;
        if (!geo || !geo.attributes?.position) return;

        if (["caliper", "brake"].some((k) => ownTag.includes(k))) {
            mesh.material = new THREE.MeshStandardMaterial({
                color: 0xdc2626,
                metalness: 0.65,
                roughness: 0.25,
            });
            return;
        }

        const tireMat = new THREE.MeshStandardMaterial({
            color: 0x0f172a,
            metalness: 0.06,
            roughness: 0.82,
            side: THREE.DoubleSide,
        });
        state.tireMaterials.push(tireMat);

        const rimMat = new THREE.MeshStandardMaterial({
            color: 0xe2e8f0,
            metalness: 0.86,
            roughness: 0.18,
            side: THREE.DoubleSide,
        });
        state.rimMaterials.push(rimMat);

        if (["tire", "tyre", "rubber", "ban"].some((k) => ownTag.includes(k))) {
            mesh.material = tireMat;
            return;
        }
        if (
            ["rim", "velg", "spoke", "hub", "disc", "rotor"].some((k) =>
                ownTag.includes(k),
            )
        ) {
            mesh.material = rimMat;
            return;
        }

        geo.computeBoundingBox();
        const lBox = geo.boundingBox;
        if (!lBox) {
            mesh.material = tireMat;
            return;
        }

        const lSize = lBox.getSize(new THREE.Vector3());
        const lCenter = lBox.getCenter(new THREE.Vector3());

        const dims = [
            { axis: "x", val: lSize.x, c: lCenter.x },
            { axis: "y", val: lSize.y, c: lCenter.y },
            { axis: "z", val: lSize.z, c: lCenter.z },
        ].sort((a, b) => b.val - a.val);

        const ax1 = dims[0];
        const ax2 = dims[1];
        const wheelRadius = Math.max(ax1.val, ax2.val) * 0.5;
        const rimSplitRadius = wheelRadius * 0.67;

        const nonIdx = geo.index ? geo.toNonIndexed() : geo.clone();
        const pos = nonIdx.attributes.position;
        const norm = nonIdx.attributes.normal;
        const uv = nonIdx.attributes.uv;

        const tirePos = [];
        const tireNorm = [];
        const tireUv = [];
        const rimPos = [];
        const rimNorm = [];
        const rimUv = [];

        const vA = new THREE.Vector3();
        const vB = new THREE.Vector3();
        const vC = new THREE.Vector3();

        for (let i = 0; i < pos.count; i += 3) {
            vA.fromBufferAttribute(pos, i);
            vB.fromBufferAttribute(pos, i + 1);
            vC.fromBufferAttribute(pos, i + 2);

            const c1 = (vA[ax1.axis] + vB[ax1.axis] + vC[ax1.axis]) / 3 - ax1.c;
            const c2 = (vA[ax2.axis] + vB[ax2.axis] + vC[ax2.axis]) / 3 - ax2.c;
            const r = Math.hypot(c1, c2);

            if (r >= rimSplitRadius) {
                for (let k = 0; k < 3; k++) {
                    tirePos.push(
                        pos.getX(i + k),
                        pos.getY(i + k),
                        pos.getZ(i + k),
                    );
                    if (norm)
                        tireNorm.push(
                            norm.getX(i + k),
                            norm.getY(i + k),
                            norm.getZ(i + k),
                        );
                    if (uv) tireUv.push(uv.getX(i + k), uv.getY(i + k));
                }
            } else {
                for (let k = 0; k < 3; k++) {
                    rimPos.push(
                        pos.getX(i + k),
                        pos.getY(i + k),
                        pos.getZ(i + k),
                    );
                    if (norm)
                        rimNorm.push(
                            norm.getX(i + k),
                            norm.getY(i + k),
                            norm.getZ(i + k),
                        );
                    if (uv) rimUv.push(uv.getX(i + k), uv.getY(i + k));
                }
            }
        }

        const mergedPos = new Float32Array(tirePos.length + rimPos.length);
        mergedPos.set(tirePos, 0);
        mergedPos.set(rimPos, tirePos.length);

        const newGeo = new THREE.BufferGeometry();
        newGeo.setAttribute(
            "position",
            new THREE.BufferAttribute(mergedPos, 3),
        );

        if (tireNorm.length + rimNorm.length > 0) {
            const mergedNorm = new Float32Array(
                tireNorm.length + rimNorm.length,
            );
            mergedNorm.set(tireNorm, 0);
            mergedNorm.set(rimNorm, tireNorm.length);
            newGeo.setAttribute(
                "normal",
                new THREE.BufferAttribute(mergedNorm, 3),
            );
        } else {
            newGeo.computeVertexNormals();
        }

        if (tireUv.length + rimUv.length > 0) {
            const mergedUv = new Float32Array(tireUv.length + rimUv.length);
            mergedUv.set(tireUv, 0);
            mergedUv.set(rimUv, tireUv.length);
            newGeo.setAttribute("uv", new THREE.BufferAttribute(mergedUv, 2));
        }

        const tireVertCount = tirePos.length / 3;
        const rimVertCount = rimPos.length / 3;

        newGeo.clearGroups();
        if (tireVertCount > 0) newGeo.addGroup(0, tireVertCount, 0);
        if (rimVertCount > 0) newGeo.addGroup(tireVertCount, rimVertCount, 1);

        mesh.geometry.dispose();
        mesh.geometry = newGeo;
        mesh.material = [tireMat, rimMat];
    }

    function createLicensePlateAssembly(
        THREE,
        plateText,
        targetMeshes,
        min,
        max,
        size,
    ) {
        const group = new THREE.Group();
        const cleanPlate = String(plateText || "ABG 001 XY").toUpperCase();

        const canvas = document.createElement("canvas");
        canvas.width = 512;
        canvas.height = 160;
        const ctx = canvas.getContext("2d");

        ctx.fillStyle = "#f8fafc";
        ctx.fillRect(0, 0, 512, 160);
        ctx.strokeStyle = "#0f172a";
        ctx.lineWidth = 10;
        ctx.strokeRect(8, 8, 496, 144);

        ctx.fillStyle = "#090d16";
        ctx.font = "900 72px monospace";
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillText(cleanPlate, 256, 68);

        ctx.font = "700 24px monospace";
        ctx.fillStyle = "#334155";
        ctx.fillText("AUTO BARITO GARAGE • TNKB", 256, 126);

        const tex = new THREE.CanvasTexture(canvas);
        if ("colorSpace" in tex && THREE.SRGBColorSpace) {
            tex.colorSpace = THREE.SRGBColorSpace;
        }

        const plateW = 0.42;
        const plateH = 0.13;
        const backingMat = new THREE.MeshStandardMaterial({
            color: 0x090d16,
            metalness: 0.6,
            roughness: 0.4,
        });
        const faceMat = new THREE.MeshBasicMaterial({ map: tex });

        const raycaster = new THREE.Raycaster();

        const frontY = min.y + size.y * 0.25;
        let frontZ = max.z + 0.008;
        if (targetMeshes && targetMeshes.length > 0) {
            raycaster.set(
                new THREE.Vector3(0, frontY, max.z + 1.0),
                new THREE.Vector3(0, 0, -1),
            );
            const hits = raycaster.intersectObjects(targetMeshes, false);
            if (hits.length > 0) {
                frontZ = hits[0].point.z + 0.012;
            }
        }

        const frontPlate = new THREE.Mesh(
            new THREE.BoxGeometry(plateW, plateH, 0.014),
            [
                backingMat,
                backingMat,
                backingMat,
                backingMat,
                faceMat,
                backingMat,
            ],
        );
        frontPlate.position.set(0, frontY, frontZ);
        group.add(frontPlate);

        const rearY = min.y + size.y * 0.45;
        let rearZ = min.z - 0.008;
        if (targetMeshes && targetMeshes.length > 0) {
            raycaster.set(
                new THREE.Vector3(0, rearY, min.z - 1.0),
                new THREE.Vector3(0, 0, 1),
            );
            const hits = raycaster.intersectObjects(targetMeshes, false);
            if (hits.length > 0) {
                rearZ = hits[0].point.z - 0.012;
            }
        }

        const rearPlate = new THREE.Mesh(
            new THREE.BoxGeometry(plateW, plateH, 0.014),
            [
                backingMat,
                backingMat,
                backingMat,
                backingMat,
                backingMat,
                faceMat,
            ],
        );
        rearPlate.position.set(0, rearY, rearZ);
        group.add(rearPlate);

        return { group, rearPlate };
    }

    function createGroundLightPools(THREE, min, max, size) {
        const glowGroup = new THREE.Group();

        const makeRadialPool = (rgbaInner, rgbaMid) => {
            const c = document.createElement("canvas");
            c.width = 256;
            c.height = 256;
            const ctx = c.getContext("2d");
            const g = ctx.createRadialGradient(128, 128, 10, 128, 128, 128);
            g.addColorStop(0, rgbaInner);
            g.addColorStop(0.55, rgbaMid);
            g.addColorStop(1, "rgba(0,0,0,0)");
            ctx.fillStyle = g;
            ctx.fillRect(0, 0, 256, 256);
            return new THREE.CanvasTexture(c);
        };

        const frontTex = makeRadialPool(
            "rgba(254, 249, 195, 0.44)",
            "rgba(253, 224, 71, 0.14)",
        );
        const rearTex = makeRadialPool(
            "rgba(239, 68, 68, 0.38)",
            "rgba(220, 38, 38, 0.12)",
        );

        [-size.x * 0.3, size.x * 0.3].forEach((lx) => {
            const fPool = new THREE.Mesh(
                new THREE.PlaneGeometry(0.95, 1.85),
                new THREE.MeshBasicMaterial({
                    map: frontTex,
                    transparent: true,
                    depthWrite: false,
                }),
            );
            fPool.rotation.x = -Math.PI / 2;
            fPool.position.set(lx, 0.007, max.z + 0.72);
            glowGroup.add(fPool);

            const rPool = new THREE.Mesh(
                new THREE.PlaneGeometry(0.85, 1.35),
                new THREE.MeshBasicMaterial({
                    map: rearTex,
                    transparent: true,
                    depthWrite: false,
                }),
            );
            rPool.rotation.x = -Math.PI / 2;
            rPool.position.set(lx, 0.007, min.z - 0.52);
            glowGroup.add(rPool);
        });

        return glowGroup;
    }

    function initShowroom(initialVehicle) {
        const container = document.getElementById("abgShowroomCanvasHost");
        if (!container || typeof window.THREE === "undefined") return;

        if (state.initialized) {
            if (initialVehicle) loadVehicle(initialVehicle);
            return;
        }

        state.initialized = true;
        const THREE = window.THREE;
        const width = container.clientWidth || 820;
        const height = container.clientHeight || 540;

        state.scene = new THREE.Scene();
        state.scene.fog = new THREE.FogExp2(0x050811, 0.028);

        state.camera = new THREE.PerspectiveCamera(
            34,
            width / height,
            0.1,
            100,
        );
        state.renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
        });
        state.renderer.setSize(width, height);
        state.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        state.renderer.shadowMap.enabled = true;
        state.renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        state.renderer.toneMapping = THREE.ACESFilmicToneMapping;
        state.renderer.toneMappingExposure = 1.08;
        state.renderer.localClippingEnabled = true;
        state.scene.environment = createStudioEnvMap(THREE, state.renderer);

        container.innerHTML = "";
        container.appendChild(state.renderer.domElement);

        state.scene.add(new THREE.HemisphereLight(0xf8fafc, 0x0f172a, 0.85));

        const keyLight = new THREE.DirectionalLight(0xffffff, 1.25);
        keyLight.position.set(4.5, 9.5, 5.5);
        keyLight.castShadow = true;
        state.scene.add(keyLight);

        const fillLeft = new THREE.DirectionalLight(0xe2e8f0, 0.72);
        fillLeft.position.set(-6.5, 3.5, 2.5);
        state.scene.add(fillLeft);

        const fillRight = new THREE.DirectionalLight(0xbae6fd, 0.65);
        fillRight.position.set(6.5, 3.2, -3.0);
        state.scene.add(fillRight);

        const rearRim = new THREE.DirectionalLight(0xfde68a, 0.55);
        rearRim.position.set(0, 4.5, -7.5);
        state.scene.add(rearRim);

        // Turntable Stage
        const stage = new THREE.Mesh(
            new THREE.CylinderGeometry(3.4, 3.6, 0.14, 96),
            new THREE.MeshStandardMaterial({
                color: 0x080c16,
                metalness: 0.88,
                roughness: 0.16,
            }),
        );
        stage.position.y = -0.07;
        stage.receiveShadow = true;
        state.scene.add(stage);

        const innerRing = new THREE.Mesh(
            new THREE.RingGeometry(2.68, 2.71, 96),
            new THREE.MeshBasicMaterial({
                color: 0x1e293b,
                side: THREE.DoubleSide,
            }),
        );
        innerRing.rotation.x = -Math.PI / 2;
        innerRing.position.y = 0.002;
        state.scene.add(innerRing);

        state.turntableRing = new THREE.Mesh(
            new THREE.TorusGeometry(3.41, 0.022, 16, 128),
            new THREE.MeshBasicMaterial({ color: 0xf59e0b }),
        );
        state.turntableRing.rotation.x = Math.PI / 2;
        state.turntableRing.position.y = 0.01;
        state.scene.add(state.turntableRing);

        const gridHelper = new THREE.GridHelper(22, 36, 0x1e293b, 0x0f172a);
        gridHelper.position.y = -0.14;
        state.scene.add(gridHelper);

        // Orbit & Zoom
        const dom = state.renderer.domElement;
        dom.style.cursor = "grab";
        dom.addEventListener("pointerdown", (e) => {
            state.isDragging = true;
            state.lastX = e.clientX;
            state.lastY = e.clientY;
            dom.style.cursor = "grabbing";
        });
        window.addEventListener("pointerup", () => {
            state.isDragging = false;
            dom.style.cursor = "grab";
        });
        window.addEventListener("pointermove", (e) => {
            if (!state.isDragging) return;
            const dx = e.clientX - state.lastX;
            const dy = e.clientY - state.lastY;
            state.lastX = e.clientX;
            state.lastY = e.clientY;
            state.targetRotY -= dx * 0.012;
            state.targetRotX = Math.max(
                0.05,
                Math.min(1.18, state.targetRotX + dy * 0.008),
            );
        });
        dom.addEventListener(
            "wheel",
            (e) => {
                e.preventDefault();
                state.targetZoom = Math.max(
                    3.2,
                    Math.min(8.8, state.targetZoom + e.deltaY * 0.004),
                );
            },
            { passive: false },
        );

        document.addEventListener("change", (e) => {
            const target = e.target;
            if (
                target &&
                target.type === "file" &&
                target.files &&
                target.files[0]
            ) {
                const f = target.files[0];
                if (
                    f.name.toLowerCase().endsWith(".glb") ||
                    f.name.toLowerCase().endsWith(".gltf")
                ) {
                    previewLocalFile(f);
                }
            }
        });

        if (typeof ResizeObserver !== "undefined") {
            new ResizeObserver(() => {
                if (!state.renderer || !state.camera) return;
                const w = container.clientWidth || 820;
                const h = container.clientHeight || 540;
                state.camera.aspect = w / h;
                state.camera.updateProjectionMatrix();
                state.renderer.setSize(w, h);
            }).observe(container);
        }

        if (initialVehicle) loadVehicle(initialVehicle);
        animate();
    }

    function autoOrientAndCenterGlb(THREE, realModel, isMoto) {
        const b1 = new THREE.Box3().setFromObject(realModel);
        const s1 = b1.getSize(new THREE.Vector3());
        if (s1.x > s1.z * 1.15) {
            realModel.rotation.y += Math.PI / 2;
        }

        realModel.updateMatrixWorld(true);
        const b2 = new THREE.Box3().setFromObject(realModel);
        const s2 = b2.getSize(new THREE.Vector3());
        const zSplitPos = b2.min.z + s2.z * 0.65;
        const zSplitNeg = b2.min.z + s2.z * 0.35;

        let maxPosY = -Infinity;
        let maxNegY = -Infinity;
        const vTmp = new THREE.Vector3();

        realModel.traverse((child) => {
            if (!child.isMesh || !child.geometry?.attributes?.position) return;
            const pos = child.geometry.attributes.position;
            const step = Math.max(1, Math.floor(pos.count / 1500));
            for (let i = 0; i < pos.count; i += step) {
                vTmp.fromBufferAttribute(pos, i).applyMatrix4(
                    child.matrixWorld,
                );
                if (vTmp.z > zSplitPos && vTmp.y > maxPosY) maxPosY = vTmp.y;
                if (vTmp.z < zSplitNeg && vTmp.y > maxNegY) maxNegY = vTmp.y;
            }
        });

        if (
            maxPosY > -Infinity &&
            maxNegY > -Infinity &&
            maxPosY > maxNegY + 0.14
        ) {
            realModel.rotation.y += Math.PI;
        }

        realModel.updateMatrixWorld(true);
        const box = new THREE.Box3().setFromObject(realModel);
        const size = box.getSize(new THREE.Vector3());
        const maxDim = Math.max(size.x, size.y, size.z) || 1;
        const targetLen = isMoto ? 2.45 : 4.45;
        const scale = targetLen / maxDim;
        realModel.scale.multiplyScalar(scale);

        realModel.updateMatrixWorld(true);
        const scaledBox = new THREE.Box3().setFromObject(realModel);
        const center = scaledBox.getCenter(new THREE.Vector3());
        realModel.position.x -= center.x;
        realModel.position.y -= scaledBox.min.y - 0.01;
        realModel.position.z -= center.z;
        realModel.updateMatrixWorld(true);
    }

    function createCleanAutomotiveBodyMaterial(THREE) {
        const mat = new THREE.MeshPhysicalMaterial({
            color: 0xffffff,
            map: null,
            vertexColors: true,
            metalness: 0.24,
            roughness: 0.22,
            clearcoat: 0.85,
            clearcoatRoughness: 0.12,
            envMapIntensity: 0.72,
            transparent: false,
            opacity: 1.0,
            transmission: 0,
            depthWrite: true,
            side: THREE.DoubleSide,
        });
        state.bodyMaterials.push(mat);
        return mat;
    }

    function classifyVertexZone(nx, ny, nz) {
        if (nz > 0.14 && ny > 0.45 && Math.abs(nx) < 0.37) {
            return "HOOD";
        }
        if (ny > 0.73 && nz >= -0.44 && nz <= 0.14) {
            return "ROOF";
        }
        if (
            (Math.abs(nx) > 0.44 &&
                ny > 0.46 &&
                ny < 0.7 &&
                nz > 0.02 &&
                nz < 0.24) ||
            ny < 0.21
        ) {
            return "ACCENTS";
        }
        if (nz > 0.38 || nz < -0.4) {
            return "BUMPERS";
        }
        return "SIDES";
    }

    function updateAllZoneVertexColors() {
        const THREE = window.THREE;
        if (!THREE || !state.modelBounds) return;

        const { min, size } = state.modelBounds;
        const cMap = {
            HOOD: new THREE.Color(state.zoneColors.HOOD),
            ROOF: new THREE.Color(state.zoneColors.ROOF),
            BUMPERS: new THREE.Color(state.zoneColors.BUMPERS),
            SIDES: new THREE.Color(state.zoneColors.SIDES),
            ACCENTS: new THREE.Color(state.zoneColors.ACCENTS),
        };
        const vTmp = new THREE.Vector3();

        state.paintableMeshes.forEach((mesh) => {
            const geo = mesh.geometry;
            const pos = geo?.attributes?.position;
            if (!pos) return;

            let colorAttr = geo.attributes.color;
            if (
                !colorAttr ||
                colorAttr.count !== pos.count ||
                colorAttr.itemSize !== 3 ||
                !(colorAttr.array instanceof Float32Array)
            ) {
                colorAttr = new THREE.BufferAttribute(
                    new Float32Array(pos.count * 3),
                    3,
                );
                geo.setAttribute("color", colorAttr);
            }

            const restAttr = geo.attributes.restPosition;
            const arr = colorAttr.array;

            for (let i = 0; i < pos.count; i++) {
                if (restAttr) {
                    vTmp.fromBufferAttribute(restAttr, i);
                } else {
                    vTmp.fromBufferAttribute(pos, i).applyMatrix4(
                        mesh.matrixWorld,
                    );
                }
                const nx = (vTmp.x - (min.x + size.x * 0.5)) / (size.x || 1);
                const ny = (vTmp.y - min.y) / (size.y || 1);
                const nz = (vTmp.z - (min.z + size.z * 0.5)) / (size.z || 1);

                const zone = classifyVertexZone(nx, ny, nz);
                const col = cMap[zone] || cMap.SIDES;
                arr[i * 3] = col.r;
                arr[i * 3 + 1] = col.g;
                arr[i * 3 + 2] = col.b;
            }
            colorAttr.needsUpdate = true;

            const mats = Array.isArray(mesh.material)
                ? mesh.material
                : [mesh.material];
            mats.forEach((mat) => {
                if (!mat) return;
                mat.map = null;
                mat.vertexColors = true;
                if (mat.color) mat.color.setHex(0xffffff);
                mat.needsUpdate = true;
            });
        });
    }

    function sliceTrianglesByPlane(triangles, axis, val) {
        const out = [];
        const lerpV = (a, b, t) => ({
            p: a.p.clone().lerp(b.p, t),
            n: a.n.clone().lerp(b.n, t).normalize(),
            uv: [
                a.uv[0] + (b.uv[0] - a.uv[0]) * t,
                a.uv[1] + (b.uv[1] - a.uv[1]) * t,
            ],
        });

        for (let i = 0; i < triangles.length; i++) {
            const tri = triangles[i];
            const d = tri.map((v) => v.p[axis] - val);
            const pos = [];
            const neg = [];

            for (let k = 0; k < 3; k++) {
                if (d[k] >= 0) pos.push(k);
                else neg.push(k);
            }

            if (pos.length === 3 || neg.length === 3) {
                out.push(tri);
                continue;
            }

            const loneIdx = pos.length === 1 ? pos[0] : neg[0];
            const i1 = (loneIdx + 1) % 3;
            const i2 = (loneIdx + 2) % 3;

            const t1 = d[loneIdx] / (d[loneIdx] - d[i1]);
            const t2 = d[loneIdx] / (d[loneIdx] - d[i2]);

            const m1 = lerpV(tri[loneIdx], tri[i1], t1);
            const m2 = lerpV(tri[loneIdx], tri[i2], t2);

            out.push([tri[loneIdx], m1, m2]);
            out.push([m1, tri[i1], tri[i2]]);
            out.push([m1, tri[i2], m2]);
        }
        return out;
    }

    function computeHingeAnchor(triList, axis, targetVal, fallbackVec) {
        if (!triList || triList.length === 0) return fallbackVec;
        let sumX = 0;
        let sumY = 0;
        let sumZ = 0;
        let count = 0;
        let minDist = Infinity;

        triList.forEach((tri) => {
            tri.forEach((v) => {
                const dist = Math.abs(v.p[axis] - targetVal);
                if (dist < minDist) minDist = dist;
            });
        });

        const tolerance = Math.max(0.05, minDist + 0.04);
        triList.forEach((tri) => {
            tri.forEach((v) => {
                if (Math.abs(v.p[axis] - targetVal) <= tolerance) {
                    sumX += v.p.x;
                    sumY += v.p.y;
                    sumZ += v.p.z;
                    count++;
                }
            });
        });

        if (count === 0) return fallbackVec;
        return fallbackVec.set(
            axis === "x" ? targetVal : sumX / count,
            axis === "y" ? targetVal : sumY / count,
            axis === "z" ? targetVal : sumZ / count,
        );
    }

    function buildDetailedChassisAssembly(THREE, min, max, size) {
        const chassisGroup = new THREE.Group();
        const railMat = new THREE.MeshStandardMaterial({
            color: 0x0f172a,
            metalness: 0.78,
            roughness: 0.4,
        });
        const steelMat = new THREE.MeshStandardMaterial({
            color: 0x64748b,
            metalness: 0.88,
            roughness: 0.26,
        });
        const springMat = new THREE.MeshStandardMaterial({
            color: 0xeab308,
            metalness: 0.65,
            roughness: 0.28,
        });

        const railLen = size.z * 0.78;
        const railY = min.y + size.y * 0.16;
        const railZ = min.z + size.z * 0.5;
        const railX = size.x * 0.24;

        [-railX, railX].forEach((rx) => {
            const rail = new THREE.Mesh(
                new THREE.BoxGeometry(0.068, 0.088, railLen),
                railMat,
            );
            rail.position.set(rx, railY, railZ);
            rail.castShadow = true;
            chassisGroup.add(rail);
        });

        [0.18, 0.38, 0.58, 0.78].forEach((zFrac) => {
            const cross = new THREE.Mesh(
                new THREE.BoxGeometry(railX * 2.06, 0.062, 0.062),
                steelMat,
            );
            cross.position.set(0, railY, min.z + size.z * zFrac);
            chassisGroup.add(cross);
        });

        [0.22, 0.78].forEach((zFrac) => {
            const axle = new THREE.Mesh(
                new THREE.CylinderGeometry(0.044, 0.044, size.x * 0.74, 16),
                steelMat,
            );
            axle.rotation.z = Math.PI / 2;
            axle.position.set(0, railY + 0.02, min.z + size.z * zFrac);
            chassisGroup.add(axle);

            const diffPumpkin = new THREE.Mesh(
                new THREE.SphereGeometry(0.098, 16, 16),
                railMat,
            );
            diffPumpkin.position.set(0, railY + 0.02, min.z + size.z * zFrac);
            chassisGroup.add(diffPumpkin);

            [-size.x * 0.34, size.x * 0.34].forEach((sx) => {
                const coil = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.046, 0.046, 0.14, 14),
                    springMat,
                );
                coil.position.set(sx, railY + 0.09, min.z + size.z * zFrac);
                chassisGroup.add(coil);
            });
        });

        const exhaustCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-0.14, railY - 0.02, min.z + size.z * 0.72),
            new THREE.Vector3(-0.22, railY - 0.03, min.z + size.z * 0.45),
            new THREE.Vector3(-0.34, railY - 0.03, min.z + size.z * 0.14),
            new THREE.Vector3(-0.38, railY - 0.02, min.z + size.z * 0.02),
        ]);
        chassisGroup.add(
            new THREE.Mesh(
                new THREE.TubeGeometry(exhaustCurve, 20, 0.028, 10, false),
                steelMat,
            ),
        );

        return chassisGroup;
    }

    function computeCenterlineHoodProfile(
        THREE,
        meshes,
        min,
        size,
        zRear,
        zFront,
    ) {
        const bins = 16;
        const maxYPerBin = new Array(bins).fill(-Infinity);
        const vTmp = new THREE.Vector3();

        meshes.forEach((mesh) => {
            const pos = mesh.geometry?.attributes?.position;
            if (!pos) return;
            mesh.updateMatrixWorld(true);
            for (let i = 0; i < pos.count; i++) {
                vTmp.fromBufferAttribute(pos, i).applyMatrix4(mesh.matrixWorld);
                if (
                    Math.abs(vTmp.x) <= size.x * 0.18 &&
                    vTmp.z >= zRear &&
                    vTmp.z <= zFront &&
                    vTmp.y >= min.y + size.y * 0.45 &&
                    vTmp.y <= min.y + size.y * 0.85
                ) {
                    const t = Math.max(
                        0,
                        Math.min(
                            0.999,
                            (vTmp.z - zRear) / (zFront - zRear || 1),
                        ),
                    );
                    const b = Math.floor(t * bins);
                    if (vTmp.y > maxYPerBin[b]) maxYPerBin[b] = vTmp.y;
                }
            }
        });

        let lastValid = min.y + size.y * 0.68;
        for (let b = 0; b < bins; b++) {
            if (maxYPerBin[b] > -Infinity) {
                lastValid = maxYPerBin[b];
            } else {
                maxYPerBin[b] = lastValid;
            }
        }
        return maxYPerBin;
    }

    function extractArticulatedPanelsFromGlb(
        THREE,
        wrapper,
        finalBox,
        finalSize,
        glassMeshes,
        exteriorTrimMeshes,
        namedMeshBuckets,
        rearPlateMesh,
    ) {
        const min = finalBox.min;
        const max = finalBox.max;
        const size = finalSize;

        // 1. Batas Kap Mesin (Kulit luar + lapisan dalam kap diangkat utuh; gril bawah tetap diam)
        const zHoodRear = min.z + size.z * 0.625;
        const zHoodFront = min.z + size.z * 0.945;
        const xHoodRearHalf = size.x * 0.388;
        const xHoodFrontHalf = size.x * 0.328;
        const yHoodCutBottom = min.y + size.y * 0.545;
        const hoodProfileBins = computeCenterlineHoodProfile(
            THREE,
            state.paintableMeshes,
            min,
            size,
            zHoodRear,
            zHoodFront,
        );

        // 2. Batas Pintu Penuh (Menembus lapisan pintu dalam |x| >= 0.195 agar kabin langsung terbuka lebar)
        const zDoorFrontStart = min.z + size.z * 0.62;
        const zDoorMidSplit = min.z + size.z * 0.395;
        const zDoorRearUpper = min.z + size.z * 0.175;
        const zDoorRearLower = min.z + size.z * 0.265;
        const yBelt = min.y + size.y * 0.56;
        const yWheelArchStep = min.y + size.y * 0.45;
        const yDoorMin = min.y + size.y * 0.225;
        const yDoorMax = min.y + size.y * 0.945;
        const xDoorInnerCut = size.x * 0.195;

        // 3. Batas Pintu Bagasi Penuh (Kulit luar + lapisan dalam bagasi + kaca belakang + spoiler diangkat utuh)
        const yTrunkMin = min.y + size.y * 0.305;
        const yTrunkMax = min.y + size.y * 0.95;
        const zTrunkBottom = min.z + size.z * 0.205;
        const zTrunkTop = min.z + size.z * 0.275;

        const hasNamedHood = namedMeshBuckets.hood.length > 0;
        const hasNamedDoorFL = namedMeshBuckets.doorFL.length > 0;
        const hasNamedDoorFR = namedMeshBuckets.doorFR.length > 0;
        const hasNamedDoorRL = namedMeshBuckets.doorRL.length > 0;
        const hasNamedDoorRR = namedMeshBuckets.doorRR.length > 0;
        const hasNamedTrunk = namedMeshBuckets.trunk.length > 0;

        const namedMountedSet = new Set();

        const mountNamedGroup = (meshList, pivotPos, panelKey) => {
            if (!meshList || meshList.length === 0) return null;
            const pivot = new THREE.Group();
            pivot.position.copy(pivotPos);

            meshList.forEach((m) => {
                namedMountedSet.add(m);
                m.updateMatrixWorld(true);
                const worldMat = m.matrixWorld.clone();

                const nonIdx = m.geometry.index
                    ? m.geometry.toNonIndexed()
                    : m.geometry.clone();
                nonIdx.deleteAttribute("color");

                const pos = nonIdx.attributes.position;
                const restArr = new Float32Array(pos.count * 3);
                const tmp = new THREE.Vector3();

                for (let i = 0; i < pos.count; i++) {
                    tmp.fromBufferAttribute(pos, i).applyMatrix4(worldMat);
                    restArr[i * 3] = tmp.x;
                    restArr[i * 3 + 1] = tmp.y;
                    restArr[i * 3 + 2] = tmp.z;
                    pos.setXYZ(
                        i,
                        tmp.x - pivotPos.x,
                        tmp.y - pivotPos.y,
                        tmp.z - pivotPos.z,
                    );
                }
                pos.needsUpdate = true;
                nonIdx.setAttribute(
                    "restPosition",
                    new THREE.BufferAttribute(restArr, 3),
                );
                nonIdx.computeVertexNormals();
                nonIdx.computeBoundingSphere();

                if (m.parent) m.parent.remove(m);
                m.geometry.dispose();
                m.geometry = nonIdx;
                m.position.set(0, 0, 0);
                m.rotation.set(0, 0, 0);
                m.scale.set(1, 1, 1);
                m.updateMatrix();

                pivot.add(m);
            });

            wrapper.add(pivot);
            state.pivots[panelKey] = pivot;
            return pivot;
        };

        if (hasNamedHood) {
            const b = new THREE.Box3();
            namedMeshBuckets.hood.forEach((m) => b.expandByObject(m));
            mountNamedGroup(
                namedMeshBuckets.hood,
                new THREE.Vector3(0, b.max.y, b.min.z),
                "hood",
            );
        }
        if (hasNamedDoorFR) {
            const b = new THREE.Box3();
            namedMeshBuckets.doorFR.forEach((m) => b.expandByObject(m));
            mountNamedGroup(
                namedMeshBuckets.doorFR,
                new THREE.Vector3(b.max.x, (b.min.y + b.max.y) * 0.5, b.max.z),
                "doorFR",
            );
        }
        if (hasNamedDoorFL) {
            const b = new THREE.Box3();
            namedMeshBuckets.doorFL.forEach((m) => b.expandByObject(m));
            mountNamedGroup(
                namedMeshBuckets.doorFL,
                new THREE.Vector3(b.min.x, (b.min.y + b.max.y) * 0.5, b.max.z),
                "doorFL",
            );
        }
        if (hasNamedDoorRR) {
            const b = new THREE.Box3();
            namedMeshBuckets.doorRR.forEach((m) => b.expandByObject(m));
            mountNamedGroup(
                namedMeshBuckets.doorRR,
                new THREE.Vector3(b.max.x, (b.min.y + b.max.y) * 0.5, b.max.z),
                "doorRR",
            );
        }
        if (hasNamedDoorRL) {
            const b = new THREE.Box3();
            namedMeshBuckets.doorRL.forEach((m) => b.expandByObject(m));
            mountNamedGroup(
                namedMeshBuckets.doorRL,
                new THREE.Vector3(b.min.x, (b.min.y + b.max.y) * 0.5, b.max.z),
                "doorRL",
            );
        }
        if (hasNamedTrunk) {
            const b = new THREE.Box3();
            namedMeshBuckets.trunk.forEach((m) => b.expandByObject(m));
            mountNamedGroup(
                namedMeshBuckets.trunk,
                new THREE.Vector3(0, b.max.y, b.max.z),
                "trunk",
            );
        }

        const slicePlanes = [
            { axis: "y", val: yBelt },
            { axis: "y", val: min.y + size.y * 0.76 },
        ];
        if (!hasNamedHood) {
            slicePlanes.push(
                { axis: "z", val: zHoodRear },
                { axis: "z", val: zHoodFront },
                { axis: "x", val: xHoodRearHalf },
                { axis: "x", val: -xHoodRearHalf },
                { axis: "x", val: xHoodFrontHalf },
                { axis: "x", val: -xHoodFrontHalf },
                { axis: "y", val: yHoodCutBottom },
            );
        }
        if (
            !hasNamedDoorFL ||
            !hasNamedDoorFR ||
            !hasNamedDoorRL ||
            !hasNamedDoorRR
        ) {
            slicePlanes.push(
                { axis: "z", val: zDoorFrontStart },
                { axis: "z", val: zDoorMidSplit },
                { axis: "z", val: zDoorRearUpper },
                { axis: "z", val: zDoorRearLower },
                { axis: "y", val: yWheelArchStep },
                { axis: "x", val: xDoorInnerCut },
                { axis: "x", val: -xDoorInnerCut },
                { axis: "y", val: yDoorMin },
                { axis: "y", val: yDoorMax },
            );
        }
        if (!hasNamedTrunk) {
            slicePlanes.push(
                { axis: "z", val: zTrunkBottom },
                { axis: "z", val: (zTrunkBottom + zTrunkTop) * 0.5 },
                { axis: "z", val: zTrunkTop },
                { axis: "x", val: size.x * 0.335 },
                { axis: "x", val: -size.x * 0.335 },
                { axis: "x", val: size.x * 0.295 },
                { axis: "x", val: -size.x * 0.295 },
                { axis: "y", val: yTrunkMin },
                { axis: "y", val: yTrunkMax },
            );
        }

        const buckets = {
            hood: [],
            doorFL: [],
            doorFR: [],
            doorRL: [],
            doorRR: [],
            trunk: [],
        };
        const glassBuckets = {
            doorFL: [],
            doorFR: [],
            doorRL: [],
            doorRR: [],
            trunk: [],
        };
        const trimBuckets = {
            hood: [],
            doorFL: [],
            doorFR: [],
            doorRL: [],
            doorRR: [],
            trunk: [],
        };

        const vA = new THREE.Vector3();
        const vB = new THREE.Vector3();
        const vC = new THREE.Vector3();
        const nA = new THREE.Vector3();
        const nB = new THREE.Vector3();
        const nC = new THREE.Vector3();
        const centroid = new THREE.Vector3();
        const normalMatrix = new THREE.Matrix3();

        const processMeshList = (meshList, category) => {
            meshList.forEach((mesh) => {
                if (namedMountedSet.has(mesh)) return;

                const geo = mesh.geometry;
                if (!geo || !geo.attributes?.position) return;

                mesh.updateMatrixWorld(true);
                const nonIdxGeo = geo.index ? geo.toNonIndexed() : geo.clone();
                const pos = nonIdxGeo.attributes.position;
                const norm = nonIdxGeo.attributes.normal;
                const uv = nonIdxGeo.attributes.uv;

                normalMatrix.getNormalMatrix(mesh.matrixWorld);

                let tris = [];
                for (let i = 0; i < pos.count; i += 3) {
                    vA.fromBufferAttribute(pos, i).applyMatrix4(
                        mesh.matrixWorld,
                    );
                    vB.fromBufferAttribute(pos, i + 1).applyMatrix4(
                        mesh.matrixWorld,
                    );
                    vC.fromBufferAttribute(pos, i + 2).applyMatrix4(
                        mesh.matrixWorld,
                    );

                    if (norm) {
                        nA.fromBufferAttribute(norm, i)
                            .applyMatrix3(normalMatrix)
                            .normalize();
                        nB.fromBufferAttribute(norm, i + 1)
                            .applyMatrix3(normalMatrix)
                            .normalize();
                        nC.fromBufferAttribute(norm, i + 2)
                            .applyMatrix3(normalMatrix)
                            .normalize();
                    } else {
                        nA.set(0, 1, 0);
                        nB.set(0, 1, 0);
                        nC.set(0, 1, 0);
                    }

                    tris.push([
                        {
                            p: vA.clone(),
                            n: nA.clone(),
                            uv: uv ? [uv.getX(i), uv.getY(i)] : [0, 0],
                        },
                        {
                            p: vB.clone(),
                            n: nB.clone(),
                            uv: uv ? [uv.getX(i + 1), uv.getY(i + 1)] : [0, 0],
                        },
                        {
                            p: vC.clone(),
                            n: nC.clone(),
                            uv: uv ? [uv.getX(i + 2), uv.getY(i + 2)] : [0, 0],
                        },
                    ]);
                }

                slicePlanes.forEach((pl) => {
                    tris = sliceTrianglesByPlane(tris, pl.axis, pl.val);
                });

                const staticPos = [];
                const staticRest = [];
                const staticNorm = [];
                const staticUv = [];

                for (let i = 0; i < tris.length; i++) {
                    const tri = tris[i];
                    centroid
                        .copy(tri[0].p)
                        .add(tri[1].p)
                        .add(tri[2].p)
                        .divideScalar(3);

                    let targetPanel = null;

                    const tHoodZ = Math.max(
                        0,
                        Math.min(
                            1,
                            (centroid.z - zHoodRear) /
                                (zHoodFront - zHoodRear || 1),
                        ),
                    );
                    const localHoodHalfX =
                        xHoodRearHalf +
                        (xHoodFrontHalf - xHoodRearHalf) * tHoodZ;
                    const binIdx = Math.min(
                        hoodProfileBins.length - 1,
                        Math.floor(tHoodZ * hoodProfileBins.length),
                    );
                    const localHoodTopY = hoodProfileBins[binIdx];

                    const tArchY = Math.max(
                        0,
                        Math.min(
                            1,
                            (centroid.y - yDoorMin) /
                                (yWheelArchStep - yDoorMin || 1),
                        ),
                    );
                    const rearDoorLimitZ =
                        centroid.y >= yWheelArchStep
                            ? zDoorRearUpper
                            : zDoorRearLower +
                              (zDoorRearUpper - zDoorRearLower) * tArchY;

                    const tTrunkY = Math.max(
                        0,
                        Math.min(
                            1,
                            (centroid.y - yTrunkMin) /
                                (yTrunkMax - yTrunkMin || 1),
                        ),
                    );
                    const localTrunkMaxZ =
                        zTrunkBottom + (zTrunkTop - zTrunkBottom) * tTrunkY;
                    const localTrunkHalfX = size.x * (0.335 - 0.04 * tTrunkY);

                    // 1. Kap Mesin (mengangkat kulit atas + lapisan dalam sekaligus, tanpa filter normal)
                    if (
                        !hasNamedHood &&
                        category !== "glass" &&
                        Math.abs(centroid.x) <= localHoodHalfX &&
                        centroid.z >= zHoodRear &&
                        centroid.z <= zHoodFront &&
                        centroid.y >=
                            Math.max(
                                yHoodCutBottom,
                                localHoodTopY - size.y * 0.145,
                            ) &&
                        centroid.y <= localHoodTopY + size.y * 0.045
                    ) {
                        targetPanel = "hood";
                    }
                    // 2. Pintu Depan Kiri & Kanan (mengangkat kulit pintu + inner door card)
                    else if (
                        Math.abs(centroid.x) >= xDoorInnerCut &&
                        centroid.z <= zDoorFrontStart &&
                        centroid.z > zDoorMidSplit &&
                        centroid.y >= yDoorMin &&
                        centroid.y <= yDoorMax
                    ) {
                        if (centroid.x > 0 && !hasNamedDoorFR)
                            targetPanel = "doorFR";
                        if (centroid.x < 0 && !hasNamedDoorFL)
                            targetPanel = "doorFL";
                    }
                    // 3. Pintu Belakang Kiri & Kanan
                    else if (
                        Math.abs(centroid.x) >= xDoorInnerCut &&
                        centroid.z <= zDoorMidSplit &&
                        centroid.z >= rearDoorLimitZ &&
                        centroid.y >= yDoorMin &&
                        centroid.y <= yDoorMax
                    ) {
                        if (centroid.x > 0 && !hasNamedDoorRR)
                            targetPanel = "doorRR";
                        if (centroid.x < 0 && !hasNamedDoorRL)
                            targetPanel = "doorRL";
                    }
                    // 4. Pintu Bagasi Belakang (mengangkat kulit luar + lapisan dalam bagasi sekaligus)
                    else if (
                        !hasNamedTrunk &&
                        Math.abs(centroid.x) <= localTrunkHalfX &&
                        centroid.z <= localTrunkMaxZ &&
                        centroid.y >= yTrunkMin &&
                        centroid.y <= yTrunkMax
                    ) {
                        targetPanel = "trunk";
                    }

                    if (targetPanel) {
                        if (category === "glass") {
                            if (glassBuckets[targetPanel])
                                glassBuckets[targetPanel].push(tri);
                        } else if (category === "trim") {
                            if (trimBuckets[targetPanel])
                                trimBuckets[targetPanel].push(tri);
                        } else {
                            buckets[targetPanel].push(tri);
                        }
                    } else {
                        for (let k = 0; k < 3; k++) {
                            staticPos.push(tri[k].p.x, tri[k].p.y, tri[k].p.z);
                            staticRest.push(tri[k].p.x, tri[k].p.y, tri[k].p.z);
                            staticNorm.push(tri[k].n.x, tri[k].n.y, tri[k].n.z);
                            staticUv.push(tri[k].uv[0], tri[k].uv[1]);
                        }
                    }
                }

                const newStaticGeo = new THREE.BufferGeometry();
                newStaticGeo.setAttribute(
                    "position",
                    new THREE.Float32BufferAttribute(staticPos, 3),
                );
                newStaticGeo.setAttribute(
                    "restPosition",
                    new THREE.Float32BufferAttribute(staticRest, 3),
                );
                newStaticGeo.setAttribute(
                    "normal",
                    new THREE.Float32BufferAttribute(staticNorm, 3),
                );
                newStaticGeo.setAttribute(
                    "uv",
                    new THREE.Float32BufferAttribute(staticUv, 2),
                );

                if (mesh.parent) mesh.parent.remove(mesh);
                mesh.position.set(0, 0, 0);
                mesh.rotation.set(0, 0, 0);
                mesh.scale.set(1, 1, 1);
                mesh.updateMatrix();
                mesh.geometry.dispose();
                mesh.geometry = newStaticGeo;
                wrapper.add(mesh);
            });
        };

        processMeshList(state.paintableMeshes, "body");
        processMeshList(glassMeshes, "glass");
        processMeshList(exteriorTrimMeshes, "trim");

        const buildPanelPivot = (
            triList,
            glassTriList,
            trimTriList,
            pivotPos,
            panelKey,
        ) => {
            if (state.pivots[panelKey]) return state.pivots[panelKey];
            if (
                (!triList || triList.length < 4) &&
                (!glassTriList || glassTriList.length < 4)
            )
                return null;

            const pivot = new THREE.Group();
            pivot.position.copy(pivotPos);

            if (triList && triList.length > 0) {
                const pArr = [];
                const rArr = [];
                const nArr = [];
                const uArr = [];

                triList.forEach((tri) => {
                    for (let k = 0; k < 3; k++) {
                        const wp = tri[k].p;
                        pArr.push(
                            wp.x - pivotPos.x,
                            wp.y - pivotPos.y,
                            wp.z - pivotPos.z,
                        );
                        rArr.push(wp.x, wp.y, wp.z);
                        nArr.push(tri[k].n.x, tri[k].n.y, tri[k].n.z);
                        uArr.push(tri[k].uv[0], tri[k].uv[1]);
                    }
                });

                const panelGeo = new THREE.BufferGeometry();
                panelGeo.setAttribute(
                    "position",
                    new THREE.Float32BufferAttribute(pArr, 3),
                );
                panelGeo.setAttribute(
                    "restPosition",
                    new THREE.Float32BufferAttribute(rArr, 3),
                );
                panelGeo.setAttribute(
                    "normal",
                    new THREE.Float32BufferAttribute(nArr, 3),
                );
                panelGeo.setAttribute(
                    "uv",
                    new THREE.Float32BufferAttribute(uArr, 2),
                );

                const panelMat = createCleanAutomotiveBodyMaterial(THREE);
                const panelMesh = new THREE.Mesh(panelGeo, panelMat);
                panelMesh.castShadow = true;
                panelMesh.receiveShadow = true;
                state.paintableMeshes.push(panelMesh);
                pivot.add(panelMesh);
            }

            if (trimTriList && trimTriList.length > 0) {
                const tpArr = [];
                const tnArr = [];
                const tuArr = [];

                trimTriList.forEach((tri) => {
                    for (let k = 0; k < 3; k++) {
                        const wp = tri[k].p;
                        tpArr.push(
                            wp.x - pivotPos.x,
                            wp.y - pivotPos.y,
                            wp.z - pivotPos.z,
                        );
                        tnArr.push(tri[k].n.x, tri[k].n.y, tri[k].n.z);
                        tuArr.push(tri[k].uv[0], tri[k].uv[1]);
                    }
                });

                const tGeo = new THREE.BufferGeometry();
                tGeo.setAttribute(
                    "position",
                    new THREE.Float32BufferAttribute(tpArr, 3),
                );
                tGeo.setAttribute(
                    "normal",
                    new THREE.Float32BufferAttribute(tnArr, 3),
                );
                tGeo.setAttribute(
                    "uv",
                    new THREE.Float32BufferAttribute(tuArr, 2),
                );

                const tMat = new THREE.MeshStandardMaterial({
                    color: 0x1e293b,
                    metalness: 0.55,
                    roughness: 0.35,
                    side: THREE.DoubleSide,
                });
                pivot.add(new THREE.Mesh(tGeo, tMat));
            }

            if (glassTriList && glassTriList.length > 0) {
                const gpArr = [];
                const gnArr = [];
                const guArr = [];

                glassTriList.forEach((tri) => {
                    for (let k = 0; k < 3; k++) {
                        const wp = tri[k].p;
                        gpArr.push(
                            wp.x - pivotPos.x,
                            wp.y - pivotPos.y,
                            wp.z - pivotPos.z,
                        );
                        gnArr.push(tri[k].n.x, tri[k].n.y, tri[k].n.z);
                        guArr.push(tri[k].uv[0], tri[k].uv[1]);
                    }
                });

                const gGeo = new THREE.BufferGeometry();
                gGeo.setAttribute(
                    "position",
                    new THREE.Float32BufferAttribute(gpArr, 3),
                );
                gGeo.setAttribute(
                    "normal",
                    new THREE.Float32BufferAttribute(gnArr, 3),
                );
                gGeo.setAttribute(
                    "uv",
                    new THREE.Float32BufferAttribute(guArr, 2),
                );

                const gMat = new THREE.MeshPhysicalMaterial({
                    color: 0x060913,
                    transparent: true,
                    opacity: 0.76,
                    side: THREE.DoubleSide,
                });
                state.glassMaterials.push(gMat);

                pivot.add(new THREE.Mesh(gGeo, gMat));
            }

            wrapper.add(pivot);
            state.pivots[panelKey] = pivot;
            return pivot;
        };

        if (!hasNamedHood) {
            const hoodAnchor = computeHingeAnchor(
                buckets.hood,
                "z",
                zHoodRear,
                new THREE.Vector3(0, hoodProfileBins[0], zHoodRear),
            );
            hoodAnchor.x = 0;
            buildPanelPivot(
                buckets.hood,
                null,
                trimBuckets.hood,
                hoodAnchor,
                "hood",
            );
        }
        if (!hasNamedDoorFR) {
            const doorFRAnchor = computeHingeAnchor(
                buckets.doorFR,
                "z",
                zDoorFrontStart,
                new THREE.Vector3(
                    size.x * 0.45,
                    min.y + size.y * 0.46,
                    zDoorFrontStart,
                ),
            );
            buildPanelPivot(
                buckets.doorFR,
                glassBuckets.doorFR,
                trimBuckets.doorFR,
                doorFRAnchor,
                "doorFR",
            );
        }
        if (!hasNamedDoorFL) {
            const doorFLAnchor = computeHingeAnchor(
                buckets.doorFL,
                "z",
                zDoorFrontStart,
                new THREE.Vector3(
                    -size.x * 0.45,
                    min.y + size.y * 0.46,
                    zDoorFrontStart,
                ),
            );
            buildPanelPivot(
                buckets.doorFL,
                glassBuckets.doorFL,
                trimBuckets.doorFL,
                doorFLAnchor,
                "doorFL",
            );
        }
        if (!hasNamedDoorRR) {
            const doorRRAnchor = computeHingeAnchor(
                buckets.doorRR,
                "z",
                zDoorMidSplit,
                new THREE.Vector3(
                    size.x * 0.45,
                    min.y + size.y * 0.46,
                    zDoorMidSplit,
                ),
            );
            buildPanelPivot(
                buckets.doorRR,
                glassBuckets.doorRR,
                trimBuckets.doorRR,
                doorRRAnchor,
                "doorRR",
            );
        }
        if (!hasNamedDoorRL) {
            const doorRLAnchor = computeHingeAnchor(
                buckets.doorRL,
                "z",
                zDoorMidSplit,
                new THREE.Vector3(
                    -size.x * 0.45,
                    min.y + size.y * 0.46,
                    zDoorMidSplit,
                ),
            );
            buildPanelPivot(
                buckets.doorRL,
                glassBuckets.doorRL,
                trimBuckets.doorRL,
                doorRLAnchor,
                "doorRL",
            );
        }
        if (!hasNamedTrunk) {
            let maxTrunkY = yTrunkMax - 0.015;
            let topEdgeZ = zTrunkTop;
            const allTrunkTris = [...buckets.trunk, ...glassBuckets.trunk];
            if (allTrunkTris.length > 0) {
                let topY = -Infinity;
                allTrunkTris.forEach((tri) =>
                    tri.forEach((v) => {
                        if (v.p.y > topY) {
                            topY = v.p.y;
                            topEdgeZ = v.p.z;
                        }
                    }),
                );
                if (topY > -Infinity) maxTrunkY = topY - 0.01;
            }
            const trunkAnchor = new THREE.Vector3(0, maxTrunkY, topEdgeZ);
            buildPanelPivot(
                buckets.trunk,
                glassBuckets.trunk,
                trimBuckets.trunk,
                trunkAnchor,
                "trunk",
            );
        }

        if (
            rearPlateMesh &&
            state.pivots.trunk &&
            rearPlateMesh.position.y >= yTrunkMin
        ) {
            const pPos = state.pivots.trunk.position;
            const worldPos = rearPlateMesh.position.clone();
            if (rearPlateMesh.parent)
                rearPlateMesh.parent.remove(rearPlateMesh);
            rearPlateMesh.position.set(
                worldPos.x - pPos.x,
                worldPos.y - pPos.y,
                worldPos.z - pPos.z,
            );
            state.pivots.trunk.add(rearPlateMesh);
        }

        // Sasis Ladder-Frame & Suspensi
        const chassisAsm = buildDetailedChassisAssembly(THREE, min, max, size);
        wrapper.add(chassisAsm);
        state.chassisGroup = chassisAsm;

        // Ruang Mesin (Posisi diperjelas agar langsung terlihat saat kap mesin diangkat)
        const bayTopY = min.y + size.y * 0.54;
        const bayH = 0.22;
        const bayBottomY = bayTopY - bayH;
        const bayCenterZ = (zHoodRear + zHoodFront) * 0.5 - 0.02;
        const bayW = xHoodRearHalf * 1.48;
        const bayL = (zHoodFront - zHoodRear) * 0.84;

        const bayMat = new THREE.MeshStandardMaterial({
            color: 0x090d16,
            metalness: 0.45,
            roughness: 0.82,
        });
        const engineBayGroup = new THREE.Group();

        const floorPan = new THREE.Mesh(
            new THREE.BoxGeometry(bayW, 0.024, bayL),
            bayMat,
        );
        floorPan.position.set(0, bayBottomY, bayCenterZ);
        engineBayGroup.add(floorPan);

        const firewall = new THREE.Mesh(
            new THREE.BoxGeometry(bayW, bayH, 0.028),
            bayMat,
        );
        firewall.position.set(0, bayBottomY + bayH / 2, zHoodRear + 0.015);
        engineBayGroup.add(firewall);

        state.engineMountInfo = {
            wrapper,
            engineBayGroup,
            yMount: bayBottomY + 0.14,
            zMount: bayCenterZ,
            scale: 0.54,
            archetype: resolveBodyArchetype(state.currentVehicle),
        };
        mountEngineIntoBay(THREE, state.activeEngineLayout);

        engineBayGroup.visible = state.hoodOpen || state.xrayOn;
        wrapper.add(engineBayGroup);
        state.glbEngineGroup = engineBayGroup;

        // Interior Kabin (RHD Indonesia: Setir Kanan, Dashboard, Konsol Tengah & Jok Two-Tone)
        const interiorGroup = new THREE.Group();
        const cabinMat = new THREE.MeshStandardMaterial({
            color: 0x0f172a,
            roughness: 0.88,
            metalness: 0.12,
        });
        const seatBolsterMat = new THREE.MeshStandardMaterial({
            color: 0x1e293b,
            roughness: 0.52,
            metalness: 0.18,
        });
        const seatInsertMat = new THREE.MeshStandardMaterial({
            color: 0x92400e,
            roughness: 0.46,
            metalness: 0.14,
        });
        const dashMat = new THREE.MeshStandardMaterial({
            color: 0x111827,
            roughness: 0.45,
            metalness: 0.25,
        });
        const clusterGlowMat = new THREE.MeshBasicMaterial({ color: 0x38bdf8 });
        const chromeTrimMat = new THREE.MeshStandardMaterial({
            color: 0xe2e8f0,
            metalness: 0.9,
            roughness: 0.16,
        });

        const cabinW = size.x * 0.36;
        const cabinFloorY = min.y + size.y * 0.235;

        const cabinFloor = new THREE.Mesh(
            new THREE.BoxGeometry(cabinW, 0.032, size.z * 0.46),
            cabinMat,
        );
        cabinFloor.position.set(0, cabinFloorY, min.z + size.z * 0.4);
        interiorGroup.add(cabinFloor);

        const centerConsole = new THREE.Mesh(
            new THREE.BoxGeometry(cabinW * 0.22, size.y * 0.13, size.z * 0.26),
            dashMat,
        );
        centerConsole.position.set(
            0,
            cabinFloorY + size.y * 0.07,
            min.z + size.z * 0.46,
        );
        interiorGroup.add(centerConsole);

        const shifter = new THREE.Mesh(
            new THREE.CylinderGeometry(0.016, 0.012, 0.07, 12),
            chromeTrimMat,
        );
        shifter.position.set(
            0,
            cabinFloorY + size.y * 0.15,
            min.z + size.z * 0.5,
        );
        shifter.rotation.x = 0.2;
        interiorGroup.add(shifter);

        const dash = new THREE.Mesh(
            new THREE.BoxGeometry(cabinW * 0.96, size.y * 0.18, 0.24),
            dashMat,
        );
        dash.position.set(0, cabinFloorY + size.y * 0.2, min.z + size.z * 0.58);
        interiorGroup.add(dash);

        const headUnit = new THREE.Mesh(
            new THREE.BoxGeometry(cabinW * 0.26, 0.065, 0.02),
            clusterGlowMat,
        );
        headUnit.position.set(
            0,
            cabinFloorY + size.y * 0.26,
            min.z + size.z * 0.55,
        );
        interiorGroup.add(headUnit);

        const clusterPanel = new THREE.Mesh(
            new THREE.BoxGeometry(cabinW * 0.24, 0.055, 0.02),
            clusterGlowMat,
        );
        clusterPanel.position.set(
            -cabinW * 0.26,
            cabinFloorY + size.y * 0.28,
            min.z + size.z * 0.55,
        );
        interiorGroup.add(clusterPanel);

        // Setir Kanan (RHD — sisi -X saat menghadap +Z)
        const steering = new THREE.Mesh(
            new THREE.TorusGeometry(0.085, 0.015, 10, 24),
            chromeTrimMat,
        );
        steering.position.set(
            -cabinW * 0.26,
            cabinFloorY + size.y * 0.28,
            min.z + size.z * 0.51,
        );
        steering.rotation.x = -0.45;
        interiorGroup.add(steering);

        [0.47, 0.3].forEach((zFrac) => {
            [-cabinW * 0.26, cabinW * 0.26].forEach((sx) => {
                const seatBase = new THREE.Mesh(
                    new THREE.BoxGeometry(cabinW * 0.38, 0.08, 0.26),
                    seatBolsterMat,
                );
                seatBase.position.set(
                    sx,
                    cabinFloorY + 0.07,
                    min.z + size.z * zFrac,
                );
                interiorGroup.add(seatBase);

                const seatCushion = new THREE.Mesh(
                    new THREE.BoxGeometry(cabinW * 0.24, 0.085, 0.24),
                    seatInsertMat,
                );
                seatCushion.position.set(
                    sx,
                    cabinFloorY + 0.074,
                    min.z + size.z * zFrac + 0.005,
                );
                interiorGroup.add(seatCushion);

                const seatBack = new THREE.Mesh(
                    new THREE.BoxGeometry(cabinW * 0.36, size.y * 0.27, 0.075),
                    seatBolsterMat,
                );
                seatBack.position.set(
                    sx,
                    cabinFloorY + size.y * 0.2,
                    min.z + size.z * zFrac - 0.11,
                );
                seatBack.rotation.x = -0.16;
                interiorGroup.add(seatBack);

                const backInsert = new THREE.Mesh(
                    new THREE.BoxGeometry(cabinW * 0.22, size.y * 0.22, 0.08),
                    seatInsertMat,
                );
                backInsert.position.set(
                    sx,
                    cabinFloorY + size.y * 0.2,
                    min.z + size.z * zFrac - 0.106,
                );
                backInsert.rotation.x = -0.16;
                interiorGroup.add(backInsert);

                const headrest = new THREE.Mesh(
                    new THREE.BoxGeometry(cabinW * 0.18, 0.078, 0.058),
                    seatBolsterMat,
                );
                headrest.position.set(
                    sx,
                    cabinFloorY + size.y * 0.36,
                    min.z + size.z * zFrac - 0.14,
                );
                interiorGroup.add(headrest);
            });
        });

        interiorGroup.visible =
            state.doorsOpen || state.trunkOpen || state.xrayOn;
        wrapper.add(interiorGroup);
        state.interiorGroup = interiorGroup;

        // Interior Bagasi Belakang (Dek Karpet & Jok Baris ke-3 Two-Tone)
        const trunkInteriorGroup = new THREE.Group();
        const cargoDeck = new THREE.Mesh(
            new THREE.BoxGeometry(cabinW * 0.94, 0.038, size.z * 0.18),
            cabinMat,
        );
        cargoDeck.position.set(0, cabinFloorY + 0.04, min.z + size.z * 0.16);
        trunkInteriorGroup.add(cargoDeck);

        [-cabinW * 0.24, cabinW * 0.24].forEach((sx) => {
            const thirdRowBase = new THREE.Mesh(
                new THREE.BoxGeometry(cabinW * 0.36, 0.07, 0.19),
                seatBolsterMat,
            );
            thirdRowBase.position.set(
                sx,
                cabinFloorY + 0.08,
                min.z + size.z * 0.18,
            );
            trunkInteriorGroup.add(thirdRowBase);

            const thirdRowBack = new THREE.Mesh(
                new THREE.BoxGeometry(cabinW * 0.34, size.y * 0.21, 0.065),
                seatInsertMat,
            );
            thirdRowBack.position.set(
                sx,
                cabinFloorY + size.y * 0.18,
                min.z + size.z * 0.12,
            );
            thirdRowBack.rotation.x = -0.12;
            trunkInteriorGroup.add(thirdRowBack);
        });

        trunkInteriorGroup.visible =
            state.trunkOpen || state.doorsOpen || state.xrayOn;
        wrapper.add(trunkInteriorGroup);
        state.trunkInteriorGroup = trunkInteriorGroup;
    }

    function mountEngineIntoBay(THREE, layout) {
        if (!state.engineMountInfo) return;
        const { engineBayGroup, yMount, zMount, scale, archetype } =
            state.engineMountInfo;

        const oldEngine = engineBayGroup.getObjectByName("abgSpecificEngine");
        if (oldEngine) engineBayGroup.remove(oldEngine);

        state.fanMeshes = [];
        const engineAssembly = buildSpecificEngineAssembly(
            THREE,
            layout,
            archetype,
        );
        engineAssembly.name = "abgSpecificEngine";
        engineAssembly.scale.setScalar(scale);
        engineAssembly.position.set(0, yMount, zMount);
        engineBayGroup.add(engineAssembly);
    }

    function mountRealGlbAsset(
        url,
        vehicle,
        onFailCallback,
        uploadedFileName = "",
    ) {
        const THREE = window.THREE;
        if (typeof THREE.GLTFLoader === "undefined") {
            if (onFailCallback) onFailCallback();
            return;
        }

        const loader = new THREE.GLTFLoader();
        loader.load(
            url,
            (gltf) => {
                if (state.vehicleGroup) state.scene.remove(state.vehicleGroup);

                state.paintableMeshes = [];
                state.bodyMaterials = [];
                state.rimMaterials = [];
                state.tireMaterials = [];
                state.glassMaterials = [];
                state.frontLampMaterials = [];
                state.rearLampMaterials = [];
                state.headlightMeshes = [];
                state.lightGlowGroup = null;
                state.pivots = {
                    hood: null,
                    doorFL: null,
                    doorFR: null,
                    doorRL: null,
                    doorRR: null,
                    trunk: null,
                };
                state.glbEngineGroup = null;
                state.interiorGroup = null;
                state.trunkInteriorGroup = null;
                state.chassisGroup = null;
                state.plateGroup = null;
                state.engineBlockGroup = null;
                state.fanMeshes = [];
                state.engineMountInfo = null;
                state.isGlbModel = true;

                const wrapper = new THREE.Group();
                const realModel = gltf.scene;
                const isMoto = Number(vehicle?.roda || 4) === 2;

                autoOrientAndCenterGlb(THREE, realModel, isMoto);

                const finalBox = new THREE.Box3().setFromObject(realModel);
                const finalSize = finalBox.getSize(new THREE.Vector3());
                const totalVol = Math.max(
                    0.01,
                    finalSize.x * finalSize.y * finalSize.z,
                );
                state.modelBounds = {
                    min: finalBox.min.clone(),
                    max: finalBox.max.clone(),
                    size: finalSize.clone(),
                };

                const detected = detectVehicleFromGlb(
                    uploadedFileName || url,
                    realModel,
                    finalSize,
                );
                if (detected && uploadedFileName) {
                    const fleetCount = propagateGlbToMatchingFleet(
                        detected,
                        url,
                    );
                    state.activeEngineLayout = detected.engineLayout;
                    if (state.currentVehicle) {
                        state.currentVehicle.model_slug = detected.slug;
                        state.currentVehicle.model_3d_url = url;
                    }
                    const slugInput =
                        document.getElementById("srUploadModelSlug");
                    const labelInput = document.getElementById(
                        "srUploadVehicleLabel",
                    );
                    const slugTag = document.getElementById("srUploadSlugTag");
                    const engineSel =
                        document.getElementById("srEngineSelector");
                    if (slugInput) slugInput.value = detected.slug;
                    if (labelInput) labelInput.value = detected.label;
                    if (slugTag) slugTag.textContent = `${detected.slug}.glb`;
                    if (engineSel) engineSel.value = detected.engineLayout;

                    const fb = document.getElementById("srSyncFeedback");
                    if (fb) {
                        fb.textContent = `🤖 AI 3D Scanner: Terdeteksi ${detected.label} • Otomatis diterapkan ke ${Math.max(1, fleetCount)} unit sejenis!`;
                        fb.classList.remove("hidden");
                    }
                }

                wrapper.add(
                    createContactShadowMesh(THREE, finalSize.x, finalSize.z),
                );

                const allSourceMeshes = [];
                const extractedGlassMeshes = [];
                const extractedTrimMeshes = [];
                const namedMeshBuckets = {
                    hood: [],
                    doorFL: [],
                    doorFR: [],
                    doorRL: [],
                    doorRR: [],
                    trunk: [],
                };

                const midZ = finalBox.min.z + finalSize.z * 0.395;

                const rawMeshes = [];
                realModel.traverse((child) => {
                    if (child.isMesh) rawMeshes.push(child);
                });

                rawMeshes.forEach((child) => {
                    allSourceMeshes.push(child);
                    child.castShadow = true;
                    child.receiveShadow = true;

                    const mBox = new THREE.Box3().setFromObject(child);
                    const mSize = mBox.getSize(new THREE.Vector3());
                    const mCenter = mBox.getCenter(new THREE.Vector3());
                    const relMinY =
                        (mBox.min.y - finalBox.min.y) / (finalSize.y || 1);
                    const relCenterY =
                        (mCenter.y - finalBox.min.y) / (finalSize.y || 1);
                    const relLenZ = mSize.z / (finalSize.z || 1);
                    const relWidthX = mSize.x / (finalSize.x || 1);
                    const volRatio = (mSize.x * mSize.y * mSize.z) / totalVol;
                    const ownTag = getOwnTag(child);

                    const origMat = Array.isArray(child.material)
                        ? child.material[0]
                        : child.material;
                    const wasTransparentGlass =
                        origMat &&
                        ((origMat.transparent === true &&
                            origMat.opacity < 0.85) ||
                            (typeof origMat.transmission === "number" &&
                                origMat.transmission > 0.15));

                    // 1. Roda: In-Place Material Grouping (100% terkunci di posisinya)
                    const isWheelZone =
                        !isMoto &&
                        relCenterY < 0.38 &&
                        Math.abs(mCenter.x) > finalSize.x * 0.26 &&
                        relLenZ < 0.25 &&
                        relWidthX < 0.32;

                    const isWheelKeyword =
                        [
                            "wheel",
                            "rim",
                            "velg",
                            "tire",
                            "tyre",
                            "ban",
                            "brake",
                            "caliper",
                            "disc",
                            "rotor",
                        ].some((k) => ownTag.includes(k)) && volRatio < 0.08;

                    if (isWheelZone || isWheelKeyword) {
                        applyInPlaceWheelMaterials(THREE, child, ownTag);
                        return;
                    }

                    // 2. Lampu Depan & Belakang
                    const isLampKeyword = [
                        "headlight",
                        "headlamp",
                        "taillight",
                        "taillamp",
                        "foglamp",
                        "drl",
                        "lampu",
                        "lamp",
                        "blinker",
                    ].some((k) => ownTag.includes(k));
                    if (isLampKeyword && volRatio < 0.04 && relLenZ < 0.2) {
                        const isFront =
                            mCenter.z >= finalBox.min.z + finalSize.z * 0.5;
                        if (isFront) {
                            const fMat = new THREE.MeshStandardMaterial({
                                color: 0xffffff,
                                emissive: 0xfef08a,
                                emissiveIntensity: state.lightsOn ? 1.5 : 0.0,
                                metalness: 0.2,
                                roughness: 0.1,
                            });
                            child.material = fMat;
                            state.frontLampMaterials.push(fMat);
                        } else {
                            const rMat = new THREE.MeshStandardMaterial({
                                color: 0xdc2626,
                                emissive: 0xef4444,
                                emissiveIntensity: state.lightsOn ? 1.4 : 0.0,
                                metalness: 0.2,
                                roughness: 0.15,
                            });
                            child.material = rMat;
                            state.rearLampMaterials.push(rMat);
                        }
                        return;
                    }

                    // 3. Kaca Jendela
                    const isGlassKeyword = [
                        "glass",
                        "window",
                        "windshield",
                        "windscreen",
                        "kaca",
                        "visor",
                        "sunroof",
                    ].some((k) => ownTag.includes(k));
                    if (
                        (isGlassKeyword || wasTransparentGlass) &&
                        relMinY > 0.38 &&
                        volRatio < 0.28
                    ) {
                        const gMat = new THREE.MeshPhysicalMaterial({
                            color: 0x090d16,
                            metalness: 0.15,
                            roughness: 0.05,
                            transparent: true,
                            opacity: state.xrayOn ? 0.16 : 0.74,
                            side: THREE.DoubleSide,
                        });
                        child.material = gMat;
                        extractedGlassMeshes.push(child);
                        state.glassMaterials.push(gMat);
                        return;
                    }

                    // 4. Interior Bawaan GLB
                    const isInteriorKeyword = [
                        "interior",
                        "seat",
                        "jok",
                        "dash",
                        "steering",
                        "setir",
                        "cabin",
                        "kabin",
                        "console",
                    ].some((k) => ownTag.includes(k));
                    if (
                        isInteriorKeyword &&
                        Math.abs(mCenter.x) < finalSize.x * 0.25 &&
                        relMinY > 0.2 &&
                        volRatio < 0.25
                    ) {
                        child.material = new THREE.MeshStandardMaterial({
                            color: 0x1e293b,
                            metalness: 0.15,
                            roughness: 0.65,
                        });
                        return;
                    }

                    // 5. Emblem Kecil & Knalpot
                    const hasBumperWord =
                        ownTag.includes("bumper") || ownTag.includes("body");
                    const isSmallChrome =
                        !hasBumperWord &&
                        ["emblem", "logo", "badge", "exhaust", "knalpot"].some(
                            (k) => ownTag.includes(k),
                        ) &&
                        volRatio < 0.008 &&
                        relWidthX < 0.55;
                    if (isSmallChrome) {
                        child.material = new THREE.MeshStandardMaterial({
                            color: 0xe2e8f0,
                            metalness: 0.92,
                            roughness: 0.14,
                        });
                        extractedTrimMeshes.push(child);
                        return;
                    }

                    const isDarkTrimKeyword =
                        !hasBumperWord &&
                        [
                            "footstep",
                            "running_board",
                            "mudflap",
                            "wiper",
                            "undercarriage",
                            "chassis",
                            "radiator",
                        ].some((k) => ownTag.includes(k)) &&
                        volRatio < 0.035;
                    if (isDarkTrimKeyword) {
                        child.material = new THREE.MeshStandardMaterial({
                            color: 0x18181b,
                            metalness: 0.35,
                            roughness: 0.58,
                        });
                        extractedTrimMeshes.push(child);
                        return;
                    }

                    // 6. Semua Panel Bodi Eksterior
                    if (child.geometry && child.geometry.attributes?.color) {
                        child.geometry.deleteAttribute("color");
                    }
                    child.material = createCleanAutomotiveBodyMaterial(THREE);
                    state.paintableMeshes.push(child);

                    if (!isMoto && relLenZ < 0.45 && volRatio < 0.22) {
                        if (
                            ["hood", "bonnet", "kap"].some((k) =>
                                ownTag.includes(k),
                            ) &&
                            mCenter.z > midZ
                        ) {
                            namedMeshBuckets.hood.push(child);
                        } else if (
                            [
                                "trunk",
                                "tailgate",
                                "hatch",
                                "backdoor",
                                "back_door",
                                "bagasi",
                            ].some((k) => ownTag.includes(k)) &&
                            mCenter.z < midZ
                        ) {
                            namedMeshBuckets.trunk.push(child);
                        } else if (
                            ["door", "pintu"].some((k) => ownTag.includes(k)) &&
                            Math.abs(mCenter.x) > finalSize.x * 0.25
                        ) {
                            const isFront =
                                ownTag.includes("front") ||
                                ownTag.includes("depan") ||
                                ownTag.includes("_fl") ||
                                ownTag.includes("_fr") ||
                                mCenter.z >= midZ;
                            if (mCenter.x > 0) {
                                (isFront
                                    ? namedMeshBuckets.doorFR
                                    : namedMeshBuckets.doorRR
                                ).push(child);
                            } else {
                                (isFront
                                    ? namedMeshBuckets.doorFL
                                    : namedMeshBuckets.doorRL
                                ).push(child);
                            }
                        }
                    }
                });

                wrapper.add(realModel);

                if (!isMoto) {
                    const glowGroup = createGroundLightPools(
                        THREE,
                        finalBox.min,
                        finalBox.max,
                        finalSize,
                    );
                    glowGroup.visible = state.lightsOn;
                    wrapper.add(glowGroup);
                    state.lightGlowGroup = glowGroup;

                    const plateData = createLicensePlateAssembly(
                        THREE,
                        vehicle?.plate_number,
                        allSourceMeshes,
                        finalBox.min,
                        finalBox.max,
                        finalSize,
                    );
                    wrapper.add(plateData.group);
                    state.plateGroup = plateData.group;

                    extractArticulatedPanelsFromGlb(
                        THREE,
                        wrapper,
                        finalBox,
                        finalSize,
                        extractedGlassMeshes,
                        extractedTrimMeshes,
                        namedMeshBuckets,
                        plateData.rearPlate,
                    );
                } else {
                    const archetype = resolveBodyArchetype(vehicle);
                    const engineAssembly = buildSpecificEngineAssembly(
                        THREE,
                        state.activeEngineLayout,
                        archetype,
                    );
                    engineAssembly.position.set(0, finalSize.y * 0.42, 0.05);
                    engineAssembly.visible = state.hoodOpen || state.xrayOn;
                    wrapper.add(engineAssembly);
                    state.glbEngineGroup = engineAssembly;
                }

                state.vehicleGroup = wrapper;
                state.scene.add(wrapper);

                const badge = document.getElementById("sr3dModeBadge");
                if (badge) {
                    badge.textContent = detected
                        ? `✨ REAL-LIFE 3D (.GLB) • ${detected.label}`
                        : "✨ REAL-LIFE 3D (.GLB)";
                    badge.className =
                        "px-2 py-0.5 rounded bg-emerald-500/25 text-emerald-300 border border-emerald-400/40 font-mono text-[9.5px] font-black";
                }

                updatePaintStatusLabel();
                updateAllZoneVertexColors();
                applyWheelStyle(state.activeVelgStyle);
                applyVisualModes();
            },
            undefined,
            () => {
                if (onFailCallback) onFailCallback();
            },
        );
    }

    function previewLocalFile(file) {
        if (!file) return;
        const blobUrl = URL.createObjectURL(file);
        mountRealGlbAsset(
            blobUrl,
            state.currentVehicle || { roda: 4, color: state.activeColorName },
            null,
            file.name,
        );
    }

    function createRealisticWheel(THREE, radius, width, isRear = false) {
        const wheelGroup = new THREE.Group();
        const tireMat = new THREE.MeshStandardMaterial({
            color: 0x0f172a,
            roughness: 0.72,
            metalness: 0.08,
        });
        state.tireMaterials.push(tireMat);

        const tire = new THREE.Mesh(
            new THREE.TorusGeometry(radius * 0.77, radius * 0.23, 28, 56),
            tireMat,
        );
        tire.rotation.y = Math.PI / 2;
        wheelGroup.add(tire);

        const barrel = new THREE.Mesh(
            new THREE.CylinderGeometry(
                radius * 0.62,
                radius * 0.62,
                width * 0.86,
                36,
            ),
            new THREE.MeshStandardMaterial({
                color: 0x090d16,
                metalness: 0.88,
                roughness: 0.2,
            }),
        );
        barrel.rotation.z = Math.PI / 2;
        wheelGroup.add(barrel);

        const rotor = new THREE.Mesh(
            new THREE.CylinderGeometry(radius * 0.5, radius * 0.5, 0.032, 36),
            new THREE.MeshStandardMaterial({
                color: 0xcbd5e1,
                metalness: 0.95,
                roughness: 0.16,
            }),
        );
        rotor.rotation.z = Math.PI / 2;
        wheelGroup.add(rotor);

        const rotorCenter = new THREE.Mesh(
            new THREE.CylinderGeometry(radius * 0.26, radius * 0.26, 0.04, 24),
            new THREE.MeshStandardMaterial({
                color: 0x334155,
                metalness: 0.85,
                roughness: 0.3,
            }),
        );
        rotorCenter.rotation.z = Math.PI / 2;
        wheelGroup.add(rotorCenter);

        const caliper = new THREE.Mesh(
            new THREE.BoxGeometry(0.095, radius * 0.28, radius * 0.18),
            new THREE.MeshStandardMaterial({
                color: 0xdc2626,
                metalness: 0.65,
                roughness: 0.24,
            }),
        );
        caliper.position.set(0, radius * 0.23, isRear ? 0.12 : -0.12);
        wheelGroup.add(caliper);

        const spokeMat = new THREE.MeshStandardMaterial({
            color: 0xe2e8f0,
            metalness: 0.88,
            roughness: 0.16,
        });
        state.rimMaterials.push(spokeMat);

        for (let i = 0; i < 5; i++) {
            const baseAngle = (i * Math.PI * 2) / 5;
            [-0.11, 0.11].forEach((offsetAngle) => {
                const spoke = new THREE.Mesh(
                    new THREE.BoxGeometry(width * 0.88, radius * 0.56, 0.032),
                    spokeMat,
                );
                spoke.rotation.x = baseAngle + offsetAngle;
                wheelGroup.add(spoke);
            });
        }

        const hub = new THREE.Mesh(
            new THREE.CylinderGeometry(
                radius * 0.14,
                radius * 0.14,
                width * 0.94,
                20,
            ),
            new THREE.MeshStandardMaterial({
                color: 0x090d16,
                metalness: 0.85,
                roughness: 0.2,
            }),
        );
        hub.rotation.z = Math.PI / 2;
        wheelGroup.add(hub);
        return wheelGroup;
    }

    function buildSpecificEngineAssembly(THREE, layout, archetype) {
        const engineGroup = new THREE.Group();
        const blockGroup = new THREE.Group();
        state.engineBlockGroup = blockGroup;

        const ironMat = new THREE.MeshStandardMaterial({
            color: 0x1e293b,
            metalness: 0.85,
            roughness: 0.35,
        });
        const alloyMat = new THREE.MeshStandardMaterial({
            color: 0xdbeafe,
            metalness: 0.88,
            roughness: 0.22,
        });
        const castAluMat = new THREE.MeshStandardMaterial({
            color: 0x94a3b8,
            metalness: 0.82,
            roughness: 0.28,
        });
        const darkCoverMat = new THREE.MeshStandardMaterial({
            color: 0x111827,
            metalness: 0.45,
            roughness: 0.38,
        });
        const rubberHoseMat = new THREE.MeshStandardMaterial({
            color: 0x090d16,
            metalness: 0.18,
            roughness: 0.65,
        });
        const redCoverMat = new THREE.MeshStandardMaterial({
            color: 0xdc2626,
            metalness: 0.62,
            roughness: 0.24,
        });
        const chromeMat = new THREE.MeshStandardMaterial({
            color: 0xffffff,
            metalness: 0.96,
            roughness: 0.1,
        });
        const turboMat = new THREE.MeshStandardMaterial({
            color: 0xb45309,
            emissive: 0x78350f,
            emissiveIntensity: 0.25,
            metalness: 0.88,
            roughness: 0.26,
        });
        const evOrangeMat = new THREE.MeshStandardMaterial({
            color: 0xf97316,
            emissive: 0xea580c,
            emissiveIntensity: 0.45,
        });
        const cyanFanMat = new THREE.MeshStandardMaterial({
            color: 0x38bdf8,
            emissive: 0x0284c7,
            emissiveIntensity: 0.55,
        });
        const yellowCapMat = new THREE.MeshStandardMaterial({
            color: 0xfacc15,
            roughness: 0.3,
        });
        const blueCapMat = new THREE.MeshStandardMaterial({
            color: 0x2563eb,
            roughness: 0.3,
        });

        if (
            archetype &&
            (archetype.startsWith("MOTO") || layout.startsWith("MOTO"))
        ) {
            const cylCount = layout === "MOTO_SPORT" ? 4 : 1;
            const crankcase = new THREE.Mesh(
                new THREE.BoxGeometry(0.28 + cylCount * 0.04, 0.26, 0.38),
                ironMat,
            );
            blockGroup.add(crankcase);
            for (let i = 0; i < cylCount; i++) {
                const xOff = (i - (cylCount - 1) / 2) * 0.08;
                const cyl = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.055, 0.055, 0.24, 18),
                    alloyMat,
                );
                cyl.position.set(xOff, 0.18, 0.08);
                cyl.rotation.x = 0.38;
                blockGroup.add(cyl);
            }
            engineGroup.add(blockGroup);
            return engineGroup;
        }

        const slamPanel = new THREE.Mesh(
            new THREE.BoxGeometry(1.06, 0.06, 0.08),
            darkCoverMat,
        );
        slamPanel.position.set(0, 0.18, 0.47);
        engineGroup.add(slamPanel);

        const radiator = new THREE.Mesh(
            new THREE.BoxGeometry(0.96, 0.34, 0.055),
            ironMat,
        );
        radiator.position.set(0, 0.0, 0.46);
        engineGroup.add(radiator);

        [-0.22, 0.22].forEach((fx) => {
            const shroud = new THREE.Mesh(
                new THREE.TorusGeometry(0.145, 0.016, 12, 28),
                darkCoverMat,
            );
            shroud.position.set(fx, 0.01, 0.42);
            engineGroup.add(shroud);

            const fanRotor = new THREE.Group();
            fanRotor.position.set(fx, 0.01, 0.425);
            const hub = new THREE.Mesh(
                new THREE.CylinderGeometry(0.035, 0.035, 0.025, 16),
                darkCoverMat,
            );
            hub.rotation.x = Math.PI / 2;
            fanRotor.add(hub);

            for (let b = 0; b < 7; b++) {
                const blade = new THREE.Mesh(
                    new THREE.BoxGeometry(0.024, 0.125, 0.008),
                    cyanFanMat,
                );
                const ang = (b * Math.PI * 2) / 7;
                blade.position.set(
                    Math.cos(ang) * 0.068,
                    Math.sin(ang) * 0.068,
                    0,
                );
                blade.rotation.z = ang + Math.PI / 2;
                blade.rotation.y = 0.35;
                fanRotor.add(blade);
            }
            engineGroup.add(fanRotor);
            state.fanMeshes.push(fanRotor);
        });

        [-0.46, 0.46].forEach((sx) => {
            const strutTop = new THREE.Mesh(
                new THREE.CylinderGeometry(0.095, 0.11, 0.07, 20),
                castAluMat,
            );
            strutTop.position.set(sx, 0.16, -0.22);
            engineGroup.add(strutTop);
            const strutNut = new THREE.Mesh(
                new THREE.CylinderGeometry(0.025, 0.025, 0.09, 12),
                chromeMat,
            );
            strutNut.position.set(sx, 0.17, -0.22);
            engineGroup.add(strutNut);
        });

        const battery = new THREE.Mesh(
            new THREE.BoxGeometry(0.22, 0.18, 0.17),
            darkCoverMat,
        );
        battery.position.set(-0.45, 0.03, 0.24);
        engineGroup.add(battery);
        const battPos = new THREE.Mesh(
            new THREE.BoxGeometry(0.055, 0.032, 0.045),
            redCoverMat,
        );
        battPos.position.set(-0.4, 0.13, 0.28);
        engineGroup.add(battPos);

        const fuseBox = new THREE.Mesh(
            new THREE.BoxGeometry(0.16, 0.12, 0.22),
            darkCoverMat,
        );
        fuseBox.position.set(-0.46, 0.06, 0.02);
        engineGroup.add(fuseBox);

        const brakeBooster = new THREE.Mesh(
            new THREE.CylinderGeometry(0.1, 0.1, 0.11, 20),
            darkCoverMat,
        );
        brakeBooster.rotation.x = Math.PI / 2;
        brakeBooster.position.set(-0.3, 0.12, -0.35);
        engineGroup.add(brakeBooster);

        const absModule = new THREE.Mesh(
            new THREE.BoxGeometry(0.13, 0.1, 0.11),
            castAluMat,
        );
        absModule.position.set(0.43, 0.1, -0.34);
        engineGroup.add(absModule);

        const washerTank = new THREE.Mesh(
            new THREE.CylinderGeometry(0.052, 0.052, 0.14, 14),
            alloyMat,
        );
        washerTank.position.set(-0.46, 0.05, 0.39);
        engineGroup.add(washerTank);
        const washerCap = new THREE.Mesh(
            new THREE.CylinderGeometry(0.028, 0.028, 0.02, 12),
            blueCapMat,
        );
        washerCap.position.set(-0.46, 0.125, 0.39);
        engineGroup.add(washerCap);

        const dipstick = new THREE.Mesh(
            new THREE.CylinderGeometry(0.015, 0.015, 0.045, 10),
            yellowCapMat,
        );
        dipstick.position.set(-0.14, 0.25, 0.2);
        blockGroup.add(dipstick);

        if (layout === "HYBRID_EV") {
            const inverter = new THREE.Mesh(
                new THREE.BoxGeometry(0.54, 0.19, 0.44),
                alloyMat,
            );
            inverter.position.set(0, 0.08, 0.04);
            blockGroup.add(inverter);

            for (let r = -3; r <= 3; r++) {
                const fin = new THREE.Mesh(
                    new THREE.BoxGeometry(0.46, 0.02, 0.018),
                    castAluMat,
                );
                fin.position.set(0, 0.18, 0.04 + r * 0.05);
                blockGroup.add(fin);
            }

            const hvModule = new THREE.Mesh(
                new THREE.BoxGeometry(0.28, 0.07, 0.24),
                evOrangeMat,
            );
            hvModule.position.set(0, 0.2, 0.04);
            blockGroup.add(hvModule);

            [-0.15, 0.15].forEach((cx) => {
                const hvCable = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.019, 0.019, 0.56, 12),
                    evOrangeMat,
                );
                hvCable.rotation.x = Math.PI / 2;
                hvCable.position.set(cx, 0.12, -0.16);
                blockGroup.add(hvCable);
            });
            engineGroup.add(blockGroup);
            return engineGroup;
        }

        if (layout === "INLINE_4_TURBO_DIESEL") {
            const block = new THREE.Mesh(
                new THREE.BoxGeometry(0.38, 0.34, 0.64),
                ironMat,
            );
            block.position.set(0, 0.0, 0.02);
            blockGroup.add(block);

            const mainCover = new THREE.Mesh(
                new THREE.BoxGeometry(0.32, 0.085, 0.58),
                darkCoverMat,
            );
            mainCover.position.set(0, 0.21, 0.02);
            blockGroup.add(mainCover);

            const centerSpine = new THREE.Mesh(
                new THREE.BoxGeometry(0.16, 0.03, 0.52),
                castAluMat,
            );
            centerSpine.position.set(0, 0.265, 0.02);
            blockGroup.add(centerSpine);

            for (let zOff = -0.18; zOff <= 0.18; zOff += 0.06) {
                const rib = new THREE.Mesh(
                    new THREE.BoxGeometry(0.28, 0.015, 0.02),
                    ironMat,
                );
                rib.position.set(0, 0.26, 0.02 + zOff);
                blockGroup.add(rib);
            }

            const emblemBoss = new THREE.Mesh(
                new THREE.CylinderGeometry(0.042, 0.042, 0.022, 20),
                chromeMat,
            );
            emblemBoss.position.set(0, 0.285, 0.14);
            blockGroup.add(emblemBoss);

            const oilCap = new THREE.Mesh(
                new THREE.CylinderGeometry(0.032, 0.032, 0.025, 16),
                yellowCapMat,
            );
            oilCap.position.set(-0.09, 0.275, -0.14);
            blockGroup.add(oilCap);

            for (let i = 0; i < 4; i++) {
                const rz = -0.16 + i * 0.115;
                const runnerCurve = new THREE.CatmullRomCurve3([
                    new THREE.Vector3(0.14, 0.22, rz),
                    new THREE.Vector3(0.26, 0.21, rz),
                    new THREE.Vector3(0.3, 0.12, rz),
                    new THREE.Vector3(0.24, 0.05, rz),
                ]);
                blockGroup.add(
                    new THREE.Mesh(
                        new THREE.TubeGeometry(
                            runnerCurve,
                            12,
                            0.024,
                            10,
                            false,
                        ),
                        castAluMat,
                    ),
                );
            }

            const intakePlenum = new THREE.Mesh(
                new THREE.CylinderGeometry(0.048, 0.048, 0.46, 16),
                castAluMat,
            );
            intakePlenum.rotation.x = Math.PI / 2;
            intakePlenum.position.set(0.28, 0.12, 0.01);
            blockGroup.add(intakePlenum);

            const turboScroll = new THREE.Mesh(
                new THREE.TorusGeometry(0.088, 0.042, 16, 28),
                turboMat,
            );
            turboScroll.rotation.y = Math.PI / 2;
            turboScroll.position.set(-0.24, 0.11, 0.06);
            blockGroup.add(turboScroll);

            const compressorWheel = new THREE.Mesh(
                new THREE.CylinderGeometry(0.062, 0.072, 0.08, 18),
                castAluMat,
            );
            compressorWheel.rotation.x = Math.PI / 2;
            compressorWheel.position.set(-0.24, 0.11, 0.15);
            blockGroup.add(compressorWheel);

            const chargeCurve = new THREE.CatmullRomCurve3([
                new THREE.Vector3(-0.24, 0.14, 0.18),
                new THREE.Vector3(-0.25, 0.22, 0.3),
                new THREE.Vector3(-0.14, 0.16, 0.4),
                new THREE.Vector3(0.0, 0.04, 0.44),
            ]);
            engineGroup.add(
                new THREE.Mesh(
                    new THREE.TubeGeometry(chargeCurve, 16, 0.032, 12, false),
                    rubberHoseMat,
                ),
            );

            const airBox = new THREE.Mesh(
                new THREE.BoxGeometry(0.22, 0.16, 0.22),
                darkCoverMat,
            );
            airBox.position.set(0.42, 0.06, 0.24);
            engineGroup.add(airBox);

            const intakeDuct = new THREE.CatmullRomCurve3([
                new THREE.Vector3(0.34, 0.14, 0.24),
                new THREE.Vector3(0.2, 0.2, 0.32),
                new THREE.Vector3(-0.16, 0.16, 0.22),
            ]);
            engineGroup.add(
                new THREE.Mesh(
                    new THREE.TubeGeometry(intakeDuct, 14, 0.034, 12, false),
                    rubberHoseMat,
                ),
            );

            engineGroup.add(blockGroup);
            return engineGroup;
        }

        const isGasTurbo = layout === "INLINE_4_TURBO_GAS";
        const transBlock = new THREE.Mesh(
            new THREE.BoxGeometry(0.62, 0.32, 0.36),
            ironMat,
        );
        transBlock.position.set(0, 0.0, 0.04);
        blockGroup.add(transBlock);

        const valveCover = new THREE.Mesh(
            new THREE.BoxGeometry(0.58, 0.095, 0.3),
            isGasTurbo ? redCoverMat : castAluMat,
        );
        valveCover.position.set(0, 0.2, 0.04);
        blockGroup.add(valveCover);

        for (let i = 0; i < 4; i++) {
            const xPos = -0.195 + i * 0.13;
            const coil = new THREE.Mesh(
                new THREE.CylinderGeometry(0.024, 0.024, 0.06, 12),
                darkCoverMat,
            );
            coil.position.set(xPos, 0.265, 0.04);
            blockGroup.add(coil);

            const runnerCurve = new THREE.CatmullRomCurve3([
                new THREE.Vector3(xPos, 0.18, -0.09),
                new THREE.Vector3(xPos, 0.23, -0.2),
                new THREE.Vector3(xPos, 0.12, -0.26),
            ]);
            blockGroup.add(
                new THREE.Mesh(
                    new THREE.TubeGeometry(runnerCurve, 10, 0.022, 10, false),
                    darkCoverMat,
                ),
            );
        }

        const airBox = new THREE.Mesh(
            new THREE.BoxGeometry(0.22, 0.16, 0.2),
            darkCoverMat,
        );
        airBox.position.set(0.43, 0.06, 0.22);
        engineGroup.add(airBox);

        const intakePipe = new THREE.CatmullRomCurve3([
            new THREE.Vector3(0.36, 0.14, 0.2),
            new THREE.Vector3(0.28, 0.22, 0.04),
            new THREE.Vector3(0.22, 0.2, -0.14),
        ]);
        engineGroup.add(
            new THREE.Mesh(
                new THREE.TubeGeometry(intakePipe, 12, 0.032, 12, false),
                isGasTurbo ? chromeMat : rubberHoseMat,
            ),
        );

        if (isGasTurbo) {
            const frontTurbo = new THREE.Mesh(
                new THREE.TorusGeometry(0.075, 0.036, 14, 24),
                turboMat,
            );
            frontTurbo.position.set(0, 0.08, 0.25);
            blockGroup.add(frontTurbo);
        }

        const strutBar = new THREE.Mesh(
            new THREE.CylinderGeometry(0.018, 0.018, 1.02, 12),
            isGasTurbo ? chromeMat : redCoverMat,
        );
        strutBar.rotation.z = Math.PI / 2;
        strutBar.position.set(0, 0.27, -0.22);
        engineGroup.add(strutBar);

        engineGroup.add(blockGroup);
        return engineGroup;
    }

    function buildCleanFallbackVehicle(vehicle) {
        const THREE = window.THREE;
        if (state.vehicleGroup) state.scene.remove(state.vehicleGroup);

        state.paintableMeshes = [];
        state.bodyMaterials = [];
        state.rimMaterials = [];
        state.tireMaterials = [];
        state.glassMaterials = [];
        state.frontLampMaterials = [];
        state.rearLampMaterials = [];
        state.headlightMeshes = [];
        state.lightGlowGroup = null;
        state.pivots = {
            hood: null,
            doorFL: null,
            doorFR: null,
            doorRL: null,
            doorRR: null,
            trunk: null,
        };
        state.glbEngineGroup = null;
        state.interiorGroup = null;
        state.trunkInteriorGroup = null;
        state.chassisGroup = null;
        state.plateGroup = null;
        state.engineBlockGroup = null;
        state.fanMeshes = [];
        state.engineMountInfo = null;
        state.isGlbModel = false;

        const group = new THREE.Group();
        const archetype = resolveBodyArchetype(vehicle);

        const paintMat = createCleanAutomotiveBodyMaterial(THREE);

        const glassMat = new THREE.MeshPhysicalMaterial({
            color: 0x060913,
            metalness: 0.12,
            roughness: 0.04,
            clearcoat: 1.0,
            transparent: true,
            opacity: 0.85,
        });
        state.glassMaterials.push(glassMat);

        const darkTrimMat = new THREE.MeshStandardMaterial({
            color: 0x0f172a,
            metalness: 0.4,
            roughness: 0.5,
        });

        const isSUV = archetype === "SUV";
        const isMPV = archetype === "MPV";
        const isHatch = archetype === "HATCHBACK";
        const rideY = isSUV ? 0.36 : 0.24;
        const bodyWidth = isSUV || isMPV ? 1.8 : 1.72;
        const len = isMPV ? 4.46 : isHatch ? 3.74 : 4.28;
        const halfL = len / 2;
        const beltY = isSUV ? 0.66 : isMPV ? 0.6 : 0.52;
        const roofY = isSUV ? 1.22 : isMPV ? 1.2 : isHatch ? 1.02 : 0.96;

        group.add(createContactShadowMesh(THREE, bodyWidth, len));

        const sideShape = new THREE.Shape();
        sideShape.moveTo(-halfL, 0.12);
        sideShape.lineTo(halfL, 0.12);
        sideShape.quadraticCurveTo(
            halfL + 0.08,
            0.34,
            halfL - 0.06,
            beltY * 0.86,
        );
        sideShape.lineTo(halfL * 0.42, beltY);
        sideShape.lineTo(halfL * 0.15, roofY);
        const rearRoofZ = isMPV
            ? -halfL * 0.78
            : isHatch
              ? -halfL * 0.68
              : -halfL * 0.42;
        sideShape.lineTo(rearRoofZ, roofY);
        if (isMPV || isHatch) {
            sideShape.lineTo(-halfL + 0.04, beltY + 0.06);
        } else {
            sideShape.lineTo(-halfL * 0.76, beltY + 0.03);
            sideShape.lineTo(-halfL + 0.04, beltY);
        }
        sideShape.lineTo(-halfL, 0.12);

        const bodyW = bodyWidth - 0.16;
        const bodyGeo = new THREE.ExtrudeGeometry(sideShape, {
            depth: bodyW,
            bevelEnabled: true,
            bevelSegments: 7,
            steps: 1,
            bevelSize: 0.08,
            bevelThickness: 0.08,
        });
        bodyGeo.rotateY(-Math.PI / 2);
        bodyGeo.translate(bodyW / 2, rideY, 0);
        const bodyMesh = new THREE.Mesh(bodyGeo, paintMat);
        group.add(bodyMesh);
        state.paintableMeshes.push(bodyMesh);

        const cabinLen = len * (isMPV ? 0.62 : isHatch ? 0.54 : 0.46);
        const cabinH = (roofY - beltY) * 0.78;
        const cabinZ = isMPV ? -0.26 : isHatch ? -0.3 : -0.14;
        const winMesh = new THREE.Mesh(
            new THREE.BoxGeometry(bodyWidth * 0.86, cabinH, cabinLen),
            glassMat,
        );
        winMesh.position.set(0, rideY + beltY + cabinH * 0.45, cabinZ);
        group.add(winMesh);

        const hoodLen = halfL * 0.53;
        const hoodPivot = new THREE.Group();
        hoodPivot.position.set(0, rideY + beltY + 0.01, halfL * 0.43);
        const hoodPanel = new THREE.Mesh(
            new THREE.BoxGeometry(bodyWidth * 0.78, 0.038, hoodLen),
            paintMat,
        );
        hoodPanel.position.set(0, 0, hoodLen / 2);
        hoodPivot.add(hoodPanel);
        group.add(hoodPivot);
        state.pivots.hood = hoodPivot;
        state.paintableMeshes.push(hoodPanel);

        state.engineMountInfo = {
            wrapper: group,
            engineBayGroup: group,
            yMount: rideY + beltY - 0.18,
            zMount: halfL * 0.66,
            scale: 1.0,
            archetype,
        };
        mountEngineIntoBay(THREE, state.activeEngineLayout);

        const grille = new THREE.Mesh(
            new THREE.BoxGeometry(bodyWidth * 0.54, 0.25, 0.08),
            darkTrimMat,
        );
        grille.position.set(0, rideY + 0.34, halfL + 0.06);
        group.add(grille);

        const hlMat = new THREE.MeshBasicMaterial({ color: 0xfef9c3 });
        state.headlightMeshes.push(hlMat);
        [-bodyWidth * 0.34, bodyWidth * 0.34].forEach((hx) => {
            const hl = new THREE.Mesh(
                new THREE.BoxGeometry(0.32, 0.09, 0.08),
                hlMat,
            );
            hl.position.set(hx, rideY + 0.42, halfL + 0.05);
            group.add(hl);
        });

        const wheelR = isSUV ? 0.45 : 0.37;
        const zFront = halfL * 0.61;
        const zRear = -halfL * 0.61;
        const xWheel = bodyWidth * 0.47;
        [
            [-xWheel, zFront, false],
            [xWheel, zFront, false],
            [-xWheel, zRear, true],
            [xWheel, zRear, true],
        ].forEach(([wx, wz, isRear]) => {
            const wObj = createRealisticWheel(THREE, wheelR, 0.24, isRear);
            wObj.position.set(wx, wheelR, wz);
            group.add(wObj);
        });

        group.updateMatrixWorld(true);
        const fbBox = new THREE.Box3().setFromObject(group);
        state.modelBounds = {
            min: fbBox.min.clone(),
            max: fbBox.max.clone(),
            size: fbBox.getSize(new THREE.Vector3()),
        };

        group.add(
            buildDetailedChassisAssembly(
                THREE,
                state.modelBounds.min,
                state.modelBounds.max,
                state.modelBounds.size,
            ),
        );
        const plateData = createLicensePlateAssembly(
            THREE,
            vehicle?.plate_number,
            [bodyMesh],
            state.modelBounds.min,
            state.modelBounds.max,
            state.modelBounds.size,
        );
        group.add(plateData.group);

        state.vehicleGroup = group;
        state.scene.add(group);

        const badge = document.getElementById("sr3dModeBadge");
        if (badge) {
            badge.textContent = "📐 3D STANDAR (UNGGAH .GLB UNTUK REAL-LIFE)";
            badge.className =
                "px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-white/15 font-mono text-[9.5px] font-extrabold";
        }

        updatePaintStatusLabel();
        updateAllZoneVertexColors();
        applyWheelStyle(state.activeVelgStyle);
        applyVisualModes();
    }

    function setAllZonesColor(colorName) {
        const name = colorName || "Putih Solid (Super White)";
        const hex = resolveColorHex(name);
        state.activeColorName = name;
        ["HOOD", "ROOF", "BUMPERS", "SIDES", "ACCENTS"].forEach((z) => {
            state.zoneColors[z] = hex;
            state.zoneColorNames[z] = name;
        });
        updatePaintStatusLabel();
        updateAllZoneVertexColors();
    }

    function setPaintZone(zoneKey) {
        state.activePaintZone = ZONE_LABELS[zoneKey] ? zoneKey : "ALL";
        const sel = document.getElementById("srPaintZoneSelector");
        if (sel) sel.value = state.activePaintZone;
        updatePaintStatusLabel();
    }

    function resetAllZonesToBase() {
        const baseName =
            state.currentVehicle?.color ||
            state.zoneColorNames.SIDES ||
            state.activeColorName;
        setPaintZone("ALL");
        setAllZonesColor(baseName);
    }

    function updatePaintStatusLabel() {
        const labelEl = document.getElementById("srActiveColorLabel");
        if (!labelEl) return;

        if (state.activePaintZone === "ALL") {
            labelEl.textContent = state.zoneColorNames.SIDES;
        } else {
            const zLabel =
                ZONE_LABELS[state.activePaintZone] || state.activePaintZone;
            const zCol =
                state.zoneColorNames[state.activePaintZone] ||
                state.activeColorName;
            labelEl.textContent = `${zLabel}: ${zCol}`;
        }
    }

    function applyPaintColor(colorName) {
        const name = colorName || "Putih Solid (Super White)";
        const hex = resolveColorHex(name);
        state.activeColorName = name;

        if (state.activePaintZone === "ALL") {
            ["HOOD", "ROOF", "BUMPERS", "SIDES", "ACCENTS"].forEach((z) => {
                state.zoneColors[z] = hex;
                state.zoneColorNames[z] = name;
            });
        } else {
            state.zoneColors[state.activePaintZone] = hex;
            state.zoneColorNames[state.activePaintZone] = name;
        }

        updatePaintStatusLabel();
        updateAllZoneVertexColors();
    }

    function applyWheelStyle(styleKey) {
        state.activeVelgStyle = VELG_PRESETS[styleKey]
            ? styleKey
            : "OEM_TWO_TONE";
        const preset = VELG_PRESETS[state.activeVelgStyle];

        const sel = document.getElementById("srVelgSelector");
        if (sel) sel.value = state.activeVelgStyle;

        state.rimMaterials.forEach((mat) => {
            if (!mat.color) return;
            mat.map = null;
            if ("metalnessMap" in mat) mat.metalnessMap = null;
            mat.color.setHex(preset.color);
            mat.metalness = preset.metalness;
            mat.roughness = preset.roughness;
            mat.needsUpdate = true;
        });
    }

    function setEngineArchitecture(layoutKey) {
        state.activeEngineLayout = layoutKey || "INLINE_4_NA";
        const sel = document.getElementById("srEngineSelector");
        if (sel) sel.value = state.activeEngineLayout;

        if (window.THREE) {
            mountEngineIntoBay(window.THREE, state.activeEngineLayout);
        }
    }

    function applyVisualModes() {
        state.bodyMaterials.forEach((mat) => {
            mat.transparent = Boolean(state.xrayOn);
            mat.opacity = state.xrayOn ? 0.2 : 1.0;
            mat.wireframe = false;
            mat.depthWrite = !state.xrayOn;
            mat.needsUpdate = true;
        });

        state.glassMaterials.forEach((mat) => {
            mat.transparent = true;
            mat.opacity = state.xrayOn ? 0.15 : 0.74;
            mat.depthWrite = !state.xrayOn;
            mat.needsUpdate = true;
        });

        if (state.glbEngineGroup) {
            state.glbEngineGroup.visible = state.hoodOpen || state.xrayOn;
        }
        if (state.interiorGroup) {
            state.interiorGroup.visible =
                state.doorsOpen || state.trunkOpen || state.xrayOn;
        }
        if (state.trunkInteriorGroup) {
            state.trunkInteriorGroup.visible =
                state.trunkOpen || state.doorsOpen || state.xrayOn;
        }
        if (state.turntableRing) {
            const anyOpen =
                state.xrayOn ||
                state.hoodOpen ||
                state.doorsOpen ||
                state.trunkOpen;
            state.turntableRing.material.color.set(
                anyOpen ? 0x38bdf8 : 0xf59e0b,
            );
        }
    }

    function loadVehicle(vehicle) {
        if (!vehicle) return;
        state.currentVehicle = vehicle;
        state.activePaintZone = "ALL";
        const baseColor = vehicle.color || "Putih Solid (Super White)";
        state.activeColorName = baseColor;
        const baseHex = resolveColorHex(baseColor);
        ["HOOD", "ROOF", "BUMPERS", "SIDES", "ACCENTS"].forEach((z) => {
            state.zoneColors[z] = baseHex;
            state.zoneColorNames[z] = baseColor;
        });

        state.activeVelgStyle = vehicle.velg_style || "OEM_TWO_TONE";
        state.activeEngineLayout = inferEngineLayoutFromVehicle(vehicle);

        const setTxt = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };
        const setVal = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.value = val;
        };

        const slug = slugifyModel(vehicle);
        const tnkb = window.PlatNomorIndonesia
            ? window.PlatNomorIndonesia.detect(vehicle.plate_number)
            : null;
        const samsatText =
            tnkb && tnkb.valid
                ? tnkb.labelLengkap
                : "TNKB Nasional / AI Catalog";

        setTxt("srPlateBadge", vehicle.plate_number || "PREVIEW-AI");
        setTxt("srTitle", vehicle.title || `${vehicle.brand} ${vehicle.model}`);
        setTxt("srSamsat", samsatText);
        setTxt(
            "srBodyClass",
            `R${vehicle.roda || 4} • ${vehicle.body_type || "Standard"} (${vehicle.chassis_code || "OEM"})`,
        );
        setTxt(
            "srEngineSpec",
            `${vehicle.engine_code || "OEM Engine"} • ${vehicle.transmission || "Auto/Manual"}`,
        );
        setTxt(
            "srHudEngineTag",
            `ENGINE: ${vehicle.engine_code || "OEM"} • CHASSIS: ${vehicle.chassis_code || "OEM"}`,
        );
        setTxt("srOilSpec", vehicle.oil_spec || "5W-30 / 0W-20 API SP");
        setTxt(
            "srOwnerInfo",
            `${vehicle.owner_name || "AI Spec Catalog"} (${vehicle.owner_code || "SPEC"})`,
        );
        setTxt("srUploadSlugTag", `${slug}.glb`);
        setTxt("srActiveColorLabel", baseColor);

        setVal("srPaintZoneSelector", "ALL");
        setVal("srUploadModelSlug", slug);
        setVal(
            "srUploadVehicleLabel",
            vehicle.title || `${vehicle.brand} ${vehicle.model}`,
        );
        setVal("srVelgSelector", state.activeVelgStyle);
        setVal("srEngineSelector", state.activeEngineLayout);

        const fb = document.getElementById("srSyncFeedback");
        if (fb) fb.classList.add("hidden");

        if (!state.scene) return;

        const targetUrl =
            state.sharedModelUrls[slug] ||
            vehicle.model_3d_url ||
            `/models/vehicles/${slug}.glb`;
        mountRealGlbAsset(targetUrl, vehicle, () => {
            buildCleanFallbackVehicle(vehicle);
        });
    }

    function buildRepaintSummaryLabel() {
        const base = state.zoneColorNames.SIDES;
        const customParts = [];
        if (state.zoneColorNames.HOOD !== base)
            customParts.push(`Kap: ${state.zoneColorNames.HOOD}`);
        if (state.zoneColorNames.ROOF !== base)
            customParts.push(`Atap: ${state.zoneColorNames.ROOF}`);
        if (state.zoneColorNames.BUMPERS !== base)
            customParts.push(`Bumper: ${state.zoneColorNames.BUMPERS}`);
        if (state.zoneColorNames.ACCENTS !== base)
            customParts.push(`Spion/Bodykit: ${state.zoneColorNames.ACCENTS}`);

        if (customParts.length === 0) return base;
        return `${base} (${customParts.join(", ")})`;
    }

    async function saveUnitCalibration() {
        const v = state.currentVehicle;
        const fb = document.getElementById("srSyncFeedback");
        const btn = document.getElementById("srBtnSaveSync");

        if (!v || !v.id) {
            if (fb) {
                fb.textContent =
                    "Pratinjau katalog AI (pilih unit pelanggan di bawah untuk menyimpan permanen).";
                fb.classList.remove("hidden");
            }
            return;
        }

        const csrf =
            document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute("content") || "";
        const fuelMap = {
            INLINE_4_TURBO_DIESEL: "Solar / Diesel",
            INLINE_4_NA: "Bensin",
            INLINE_4_TURBO_GAS: "Bensin Pertamax Turbo",
            HYBRID_EV: "Hybrid (Bensin + Listrik)",
            MOTO_SINGLE: "Bensin",
            MOTO_SPORT: "Bensin",
        };

        const finalColorString = buildRepaintSummaryLabel();

        if (btn) {
            btn.disabled = true;
            btn.textContent = "Menyimpan ke Database...";
        }

        try {
            const res = await fetch(
                `/superadmin/kendaraan/${v.id}/quick-visual-sync`,
                {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": csrf,
                    },
                    body: JSON.stringify({
                        color: finalColorString,
                        velg_style: state.activeVelgStyle,
                        engine_layout: state.activeEngineLayout,
                        fuel_type:
                            fuelMap[state.activeEngineLayout] || v.fuel_type,
                    }),
                },
            );

            const data = await res.json();
            if (data.ok) {
                v.color = data.color;
                v.velg_style = data.velg_style;
                v.engine_layout = data.engine_layout;
                v.fuel_type = data.fuel_type;

                const card = document.querySelector(
                    `.sr-deck-card[data-unit-id="${v.id}"]`,
                );
                if (card) {
                    card.dataset.vehicle = JSON.stringify(v);
                }

                if (fb) {
                    fb.textContent = "✅ " + data.message;
                    fb.classList.remove("hidden");
                }
            }
        } catch (err) {
            if (fb) {
                fb.textContent =
                    "Gagal menyinkronkan ke server. Periksa koneksi.";
                fb.classList.remove("hidden");
            }
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = "💾 Simpan Warna, Velg & Mesin ke Unit Ini";
            }
        }
    }

    function toggleDoors() {
        state.autoSpin = false;
        state.doorsOpen = !state.doorsOpen;
        if (state.doorsOpen) {
            state.targetRotY = 0.88;
            state.targetRotX = 0.28;
            state.targetZoom = 5.1;
        }
        applyVisualModes();
        updateToggleBtnStyles();
    }

    function toggleTrunk() {
        state.autoSpin = false;
        state.trunkOpen = !state.trunkOpen;
        if (state.trunkOpen) {
            state.targetRotY = Math.PI - 0.32;
            state.targetRotX = 0.26;
            state.targetZoom = 5.0;
        }
        applyVisualModes();
        updateToggleBtnStyles();
    }

    function toggleAllOpen() {
        state.autoSpin = false;
        const targetState = !(
            state.hoodOpen &&
            state.doorsOpen &&
            state.trunkOpen
        );
        state.hoodOpen = targetState;
        state.doorsOpen = targetState;
        state.trunkOpen = targetState;
        if (targetState) {
            state.targetRotY = 0.72;
            state.targetRotX = 0.34;
            state.targetZoom = 5.6;
        }
        applyVisualModes();
        updateToggleBtnStyles();
    }

    function setCameraPreset(preset) {
        state.autoSpin = false;
        updateToggleBtnStyles();

        if (preset === "hood") {
            state.hoodOpen = !state.hoodOpen;
            if (state.hoodOpen) {
                state.targetRotY = 0.48;
                state.targetRotX = 0.44;
                state.targetZoom = 4.4;
            }
            applyVisualModes();
            updateToggleBtnStyles();
            return;
        }

        if (preset === "doors") {
            toggleDoors();
            return;
        }

        if (preset === "trunk") {
            toggleTrunk();
            return;
        }

        if (preset === "openall") {
            toggleAllOpen();
            return;
        }

        if (preset === "xray") {
            state.xrayOn = !state.xrayOn;
            if (state.xrayOn) {
                state.targetRotY = 0.72;
                state.targetRotX = 0.34;
                state.targetZoom = 5.0;
            }
            applyVisualModes();
            updateToggleBtnStyles();
            return;
        }

        switch (preset) {
            case "front":
                state.targetRotY = 0.0;
                state.targetRotX = 0.16;
                state.targetZoom = 5.2;
                break;
            case "side":
                state.targetRotY = Math.PI / 2;
                state.targetRotX = 0.14;
                state.targetZoom = 5.8;
                break;
            case "rear":
                state.targetRotY = Math.PI;
                state.targetRotX = 0.18;
                state.targetZoom = 5.2;
                break;
            default:
                state.targetRotY = 0.65;
                state.targetRotX = 0.22;
                state.targetZoom = 5.8;
                break;
        }
    }

    function toggleAutoSpin() {
        state.autoSpin = !state.autoSpin;
        updateToggleBtnStyles();
    }

    function toggleHeadlights() {
        state.lightsOn = !state.lightsOn;
        state.headlightMeshes.forEach((mat) =>
            mat.color.set(state.lightsOn ? 0xfef9c3 : 0x334155),
        );
        state.frontLampMaterials.forEach((mat) => {
            mat.emissiveIntensity = state.lightsOn ? 1.5 : 0.0;
        });
        state.rearLampMaterials.forEach((mat) => {
            mat.emissiveIntensity = state.lightsOn ? 1.4 : 0.0;
        });
        if (state.lightGlowGroup) state.lightGlowGroup.visible = state.lightsOn;
        updateToggleBtnStyles();
    }

    function updateToggleBtnStyles() {
        const spinBtn = document.getElementById("srBtnSpin");
        const lightBtn = document.getElementById("srBtnLights");
        const xrayBtn = document.getElementById("srBtnXray");
        const hoodBtn = document.getElementById("srBtnHood");
        const doorsBtn = document.getElementById("srBtnDoors");
        const trunkBtn = document.getElementById("srBtnTrunk");

        const activeCls =
            "px-3 py-1.5 rounded-xl bg-emerald-400 text-slate-950 font-mono text-[11px] font-black cursor-pointer";
        const idleCls =
            "px-3 py-1.5 rounded-xl bg-white/10 text-emerald-300 border border-emerald-400/30 font-mono text-[11px] font-bold cursor-pointer";

        if (spinBtn)
            spinBtn.className = state.autoSpin
                ? "px-3 py-1.5 rounded-xl bg-amber-400 text-slate-950 font-mono text-[11px] font-black cursor-pointer"
                : "px-3 py-1.5 rounded-xl bg-white/10 text-slate-300 border border-white/15 font-mono text-[11px] font-bold cursor-pointer";
        if (lightBtn)
            lightBtn.className = state.lightsOn
                ? "px-3 py-1.5 rounded-xl bg-yellow-300 text-slate-950 font-mono text-[11px] font-black cursor-pointer"
                : "px-3 py-1.5 rounded-xl bg-white/10 text-slate-300 border border-white/15 font-mono text-[11px] font-bold cursor-pointer";
        if (hoodBtn) hoodBtn.className = state.hoodOpen ? activeCls : idleCls;
        if (doorsBtn)
            doorsBtn.className = state.doorsOpen ? activeCls : idleCls;
        if (trunkBtn)
            trunkBtn.className = state.trunkOpen ? activeCls : idleCls;
        if (xrayBtn)
            xrayBtn.className = state.xrayOn
                ? "px-3 py-1.5 rounded-xl bg-cyan-400 text-slate-950 font-mono text-[11px] font-black cursor-pointer"
                : "px-3 py-1.5 rounded-xl bg-white/10 text-cyan-300 border border-cyan-400/30 font-mono text-[11px] font-bold cursor-pointer";
    }

    function animate() {
        requestAnimationFrame(animate);
        if (!state.renderer || !state.scene || !state.camera) return;

        const now = performance.now();

        if (state.autoSpin && !state.isDragging) state.targetRotY += 0.0045;

        if (state.hoodOpen || state.xrayOn) {
            state.fanMeshes.forEach((fan, idx) => {
                fan.rotation.z += idx % 2 === 0 ? 0.24 : -0.24;
            });
            if (state.engineBlockGroup) {
                state.engineBlockGroup.position.y =
                    Math.sin(now * 0.055) * 0.0012;
            }
        }

        const targetHood = state.hoodOpen ? -0.62 : 0;
        const targetDoors = state.doorsOpen ? 0.76 : 0;
        const targetTrunk = state.trunkOpen ? 0.74 : 0;

        state.angles.hood += (targetHood - state.angles.hood) * 0.14;
        state.angles.doors += (targetDoors - state.angles.doors) * 0.14;
        state.angles.trunk += (targetTrunk - state.angles.trunk) * 0.14;

        if (state.pivots.hood) state.pivots.hood.rotation.x = state.angles.hood;
        if (state.pivots.doorFR)
            state.pivots.doorFR.rotation.y = -state.angles.doors;
        if (state.pivots.doorRR)
            state.pivots.doorRR.rotation.y = -state.angles.doors * 0.9;
        if (state.pivots.doorFL)
            state.pivots.doorFL.rotation.y = state.angles.doors;
        if (state.pivots.doorRL)
            state.pivots.doorRL.rotation.y = state.angles.doors * 0.9;
        if (state.pivots.trunk)
            state.pivots.trunk.rotation.x = state.angles.trunk;

        state.rotY += (state.targetRotY - state.rotY) * 0.09;
        state.rotX += (state.targetRotX - state.rotX) * 0.09;
        state.zoom += (state.targetZoom - state.zoom) * 0.09;

        const r = state.zoom;
        state.camera.position.x =
            r * Math.sin(state.rotY) * Math.cos(state.rotX);
        state.camera.position.y = Math.max(
            0.55,
            r * Math.sin(state.rotX) + 0.55,
        );
        state.camera.position.z =
            r * Math.cos(state.rotY) * Math.cos(state.rotX);
        state.camera.lookAt(0, 0.66, 0);

        state.renderer.render(state.scene, state.camera);
    }

    window.ABGShowroom3D = {
        init: initShowroom,
        loadVehicle,
        previewLocalFile,
        setCameraPreset,
        toggleAutoSpin,
        toggleHeadlights,
        toggleDoors,
        toggleTrunk,
        toggleAllOpen,
        setPaintZone,
        resetAllZonesToBase,
        applyPaintColor,
        setWheelStyle: applyWheelStyle,
        setEngineArchitecture,
        saveUnitCalibration,
    };
})();
