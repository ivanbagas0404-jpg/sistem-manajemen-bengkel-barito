(function () {
    "use strict";

    const CFG = window.WALKIN_CONFIG || {};
    const DB_CATALOG_ITEMS = Array.isArray(CFG.dbCatalog) ? CFG.dbCatalog : [];
    const REGISTERED_UNITS = Array.isArray(CFG.registeredUnits)
        ? CFG.registeredUnits
        : [];
    let TODAY_QUOTA = CFG.todayQuota || null;
    let matchedExistingUnit = null;
    let isQuotaPolling = false;

    const CATALOG_DATA = Array.isArray(window.VEHICLE_CATALOG)
        ? window.VEHICLE_CATALOG.map((item) => ({
              brand: String(item.brand || "").toUpperCase(),
              rawBrand: String(item.brand || ""),
              origin: item.origin || "",
              code: String(item.code || "JPN").toUpperCase(),
              roda: Number(item.roda || 4),
              wheel: Number(item.roda) === 2 ? "Roda 2" : "Roda 4",
              models: Array.isArray(item.models) ? item.models : [],
          }))
        : [];

    if (DB_CATALOG_ITEMS.length > 0) {
        DB_CATALOG_ITEMS.forEach((item) => {
            if (!item.brand || !item.name) return;
            const bUpper = String(item.brand).toUpperCase();
            let brandEntry = CATALOG_DATA.find(
                (b) => b.brand === bUpper && b.wheel === item.wheel_type,
            );
            if (!brandEntry) {
                brandEntry = {
                    brand: bUpper,
                    rawBrand: item.brand,
                    origin: "Database Bengkel",
                    code: "DB",
                    roda: item.wheel_type === "Roda 2" ? 2 : 4,
                    wheel: item.wheel_type,
                    models: [],
                };
                CATALOG_DATA.push(brandEntry);
            }
            const exists = brandEntry.models.some(
                (m) => m.name.toLowerCase() === item.name.toLowerCase(),
            );
            if (!exists) {
                brandEntry.models.unshift({
                    name: item.name,
                    body:
                        item.vehicle_type ||
                        (brandEntry.roda === 2 ? "Matic / Skutik" : "MPV"),
                });
            }
        });
    }

    const SWATCH_LIST =
        Array.isArray(window.PAINT_SWATCHES) && window.PAINT_SWATCHES.length > 0
            ? window.PAINT_SWATCHES
            : [
                  {
                      name: "Putih (Super White)",
                      hex: "#F8FAFC",
                      border: "#CBD5E1",
                  },
                  {
                      name: "Hitam (Attitude Black)",
                      hex: "#0F172A",
                      border: "#334155",
                  },
                  {
                      name: "Silver Metallic",
                      hex: "#CBD5E1",
                      border: "#94A3B8",
                  },
                  {
                      name: "Abu-Abu (Gunmetal Grey)",
                      hex: "#475569",
                      border: "#334155",
                  },
                  {
                      name: "Merah (Crimson Red)",
                      hex: "#DC2626",
                      border: "#991B1B",
                  },
                  {
                      name: "Biru (Deep Blue Mica)",
                      hex: "#1D4ED8",
                      border: "#1E3A8A",
                  },
              ];

    const BODY_OPTIONS_4W = [
        "MPV",
        "SUV",
        "Crossover / Compact SUV",
        "LCGC",
        "Hatchback",
        "Sedan",
        "Pick Up / Double Cabin",
        "Minibus / Van / Niaga",
        "Sport / Coupe",
    ];

    const BODY_OPTIONS_2W = [
        "Matic / Skutik",
        "Bebek / Cub",
        "Sport / Naked",
        "Trail / Adventure",
        "Big Bike / Moge (>250cc)",
    ];

    const FUEL_OPTIONS_4W = [
        { value: "Bensin", label: "Bensin", sub: "Gasoline" },
        { value: "Diesel", label: "Diesel", sub: "Solar / Dex" },
        { value: "Hybrid", label: "Hybrid", sub: "HEV / e-Power" },
        { value: "Listrik (EV)", label: "Listrik (EV)", sub: "Full Electric" },
    ];

    const FUEL_OPTIONS_2W = [
        { value: "Bensin", label: "Bensin", sub: "Pertalite / Pertamax" },
        { value: "Listrik (EV)", label: "Listrik (EV)", sub: "Motor Listrik" },
    ];

    const TRANS_OPTIONS_4W = [
        {
            value: "Automatic (AT / CVT)",
            label: "Automatic (AT / CVT)",
            short: "AT / CVT",
        },
        { value: "Manual (MT)", label: "Manual (MT)", short: "MT" },
    ];

    const TRANS_OPTIONS_2W = [
        {
            value: "Matic (CVT)",
            label: "Otomatis / Matic (CVT)",
            short: "MATIC",
        },
        {
            value: "Manual Kopling",
            label: "Manual Kopling (Sport / Trail)",
            short: "MANUAL",
        },
        {
            value: "Semi-Otomatis (Bebek)",
            label: "Semi-Otomatis (Bebek / Cub)",
            short: "SEMI-AUTO",
        },
    ];

    const QUICK_TAGS_4W = [
        "Oli Full Synthetic",
        "Mesin Turbo / Diesel",
        "Full PPF / Nano Coating",
        "Velg Aftermarket R18+",
        "Suspensi Ceper / Airsus",
        "Kondisi Kotor Berlumpur",
    ];

    const QUICK_TAGS_2W = [
        "Oli Matic / Scooter",
        "Full Coating / Cat Doff",
        "Knalpot Racing / Aftermarket",
        "Velg Repaint / Jari-Jari",
        "Cuci Kolong & Rantai Bersih",
    ];

    const PLATE_PREFIX_MAP = {
        AB: "DIY • YOGYAKARTA",
        AD: "SOLO RAYA",
        AA: "KEDU / MAGELANG",
        H: "SEMARANG",
        R: "BANYUMAS",
        G: "PEKALONGAN",
        K: "PATI",
        B: "JABODETABEK",
        D: "BANDUNG",
        F: "BOGOR / SUKABUMI",
        E: "CIREBON",
        T: "KARAWANG / PURWAKARTA",
        Z: "GARUT / TASIKMALAYA",
        L: "SURABAYA",
        W: "SIDOARJO / GRESIK",
        N: "MALANG / PASURUAN",
        AG: "KEDIRI / BLITAR",
        AE: "MADIUN / PONOROGO",
        P: "BESUKI / BANYUWANGI",
        M: "MADURA",
        DK: "BALI",
        BG: "SUMATERA SELATAN",
        BK: "SUMATERA UTARA",
        BA: "SUMATERA BARAT",
        BM: "RIAU",
        BH: "JAMBI",
        BE: "LAMPUNG",
    };

    let currentWheelClass = CFG.oldWheel || "";
    let currentRegion = "ALL";
    let selectedBrandObj = null;
    let selectedModelName = CFG.oldModel || "";
    let currentBodyType = CFG.oldBody || "";
    let currentFuelType = CFG.oldFuel || "Bensin";
    let currentTransmission = CFG.oldTrans || "Automatic (AT / CVT)";
    let currentPaintFinish = "Glossy / Metalik";
    let currentServiceType = CFG.oldService || "Cuci";

    function escapeHtml(str) {
        return String(str ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function canAcceptService(srv) {
        if (!TODAY_QUOTA) return true;
        if (srv === "Cuci")
            return Boolean(
                TODAY_QUOTA.can_accept_cuci ?? TODAY_QUOTA.is_open ?? true,
            );
        if (srv === "Servis") return Boolean(TODAY_QUOTA.can_accept_servis);
        if (srv === "Kombo") return Boolean(TODAY_QUOTA.can_accept_kombo);
        return true;
    }

    function formatShortColor(fullColorName) {
        if (!fullColorName) return "-";
        return fullColorName.split("(")[0].trim();
    }

    function detectPlateRegion(plate) {
        const clean = plate.trim().toUpperCase();
        const match = clean.match(/^([A-Z]{1,2})\s*\d/);
        if (match && PLATE_PREFIX_MAP[match[1]]) {
            return PLATE_PREFIX_MAP[match[1]];
        }
        return "";
    }

    window.syncLivePlate = function (val) {
        const clean = val.trim().toUpperCase();
        document.getElementById("previewPlateText").textContent =
            clean !== "" ? clean : "AB 0000 XX";

        const regionText = detectPlateRegion(clean);
        const hintEl = document.getElementById("plateRegionHint");
        const hudTag = document.getElementById("previewPlateRegionTag");

        if (regionText !== "") {
            if (hintEl) hintEl.textContent = "WILAYAH: " + regionText;
            if (hudTag) {
                hudTag.textContent = regionText;
                hudTag.classList.remove("hidden");
            }
        } else {
            if (hintEl) hintEl.textContent = "";
            if (hudTag) hudTag.classList.add("hidden");
        }

        const compact = clean.replace(/\s+/g, "");
        const banner = document.getElementById("existingUnitMatchBanner");
        if (compact.length >= 4 && REGISTERED_UNITS.length > 0) {
            const found = REGISTERED_UNITS.find(
                (u) => String(u.plate || "").replace(/\s+/g, "") === compact,
            );
            if (found) {
                matchedExistingUnit = found;
                document.getElementById("existingUnitTitle").textContent =
                    `Unit Terdaftar: ${found.brand} ${found.vehicle_name} (${found.year || "-"})`;
                document.getElementById("existingUnitSubtitle").textContent =
                    `Pemilik: ${found.owner_name || "Pelanggan"} • Warna: ${found.color || "-"}`;
                banner.classList.remove("hidden");
                banner.classList.add("flex");
            } else {
                matchedExistingUnit = null;
                banner.classList.add("hidden");
                banner.classList.remove("flex");
            }
        } else {
            matchedExistingUnit = null;
            banner.classList.add("hidden");
            banner.classList.remove("flex");
        }

        updateReadinessAndStepper();
    };

    window.applyMatchedExistingUnit = function () {
        if (!matchedExistingUnit) return;
        const u = matchedExistingUnit;

        window.selectWheelClass(u.wheel_type || "Roda 4", false);

        selectedBrandObj =
            CATALOG_DATA.find(
                (b) => b.brand === u.brand && b.wheel === u.wheel_type,
            ) || null;
        selectedModelName = u.vehicle_name;

        document.getElementById("hiddenBrand").value = u.brand;
        document.getElementById("hiddenVehicleName").value = u.vehicle_name;
        document.getElementById("previewBrandText").textContent =
            u.brand || "-";
        document.getElementById("previewModelTitle").textContent =
            u.vehicle_name || "-";
        document.getElementById("previewStatusText").textContent =
            "REPEAT_UNIT ✓";
        document.getElementById("previewStatusText").className =
            "font-mono text-xs text-emerald-300 font-black";

        if (u.vehicle_type) currentBodyType = u.vehicle_type;
        if (u.fuel_type) currentFuelType = u.fuel_type;
        if (u.transmission) currentTransmission = u.transmission;

        renderPowertrainControls(currentWheelClass);
        window.renderBrandAndModelGrid();

        if (u.year) {
            const yrBtn = document.querySelector(
                `.year-pill[data-year="${u.year}"]`,
            );
            window.selectYear(u.year, yrBtn);
            if (!yrBtn) {
                const sel = document.getElementById("fullYearSelect");
                if (sel) sel.value = u.year;
            }
        }

        if (u.color) {
            document.getElementById("hiddenColor").value = u.color;
            document.getElementById("previewColorText").textContent =
                formatShortColor(u.color);
            const swIdx = SWATCH_LIST.findIndex(
                (s) => s.name.toLowerCase() === u.color.toLowerCase(),
            );
            if (swIdx >= 0) {
                const swBtn = document.querySelector(
                    `.color-pill[data-swatch-idx="${swIdx}"]`,
                );
                window.selectColorByIndex(swIdx, swBtn);
            }
        }

        if (u.owner_name && !u.owner_name.startsWith("Pelanggan Walk-In")) {
            document.getElementById("inputCustomer").value = u.owner_name;
        }
        if (u.owner_phone) {
            document.getElementById("inputCustomerPhone").value = u.owner_phone;
        }

        window.syncCustomerAndServicePreview();
        updateReadinessAndStepper();
    };

    window.toggleManualEntryBox = function () {
        const box = document.getElementById("manualEntryBox");
        const icon = document.getElementById("manualToggleIcon");
        if (!box) return;

        const isHidden = box.classList.contains("hidden");
        if (isHidden) {
            box.classList.remove("hidden");
            if (icon) icon.textContent = "−";
        } else {
            box.classList.add("hidden");
            if (icon) icon.textContent = "+";
        }
    };

    function inferSmartSpecs(brandName, modelName, bodyType, wheel) {
        const text = (
            brandName +
            " " +
            modelName +
            " " +
            bodyType
        ).toLowerCase();

        if (wheel === "Roda 2") {
            let fuel = "Bensin";
            if (/\b(ev|electric|gesits|alva|polytron)\b/.test(text)) {
                fuel = "Listrik (EV)";
            }

            let trans = "Matic (CVT)";
            if (
                bodyType.includes("Bebek") ||
                /\b(supra|revo|sonic|mx king|jupiter|satria)\b/.test(text)
            ) {
                trans = "Semi-Otomatis (Bebek)";
            } else if (
                bodyType.includes("Sport") ||
                bodyType.includes("Trail") ||
                (bodyType.includes("Big Bike") &&
                    !/\b(forza|xmax|gts)\b/.test(text))
            ) {
                trans = "Manual Kopling";
            }

            return { fuel, trans };
        }

        let fuel = "Bensin";
        if (
            /\b(ev|ioniq|air ev|binguo|cloud|atto|seal|dolphin|bz4x|leaf)\b/.test(
                text,
            )
        ) {
            fuel = "Listrik (EV)";
        } else if (/\b(hybrid|zenix|e-power|300h)\b/.test(text)) {
            fuel = "Hybrid";
        } else if (
            /\b(2\.8|2\.4|diesel|pajero|triton|l300|hilux|hiace|panther|mu-x|d-max|traga|elf|ranger|everest|trailblazer|colorado|gran max|carry)\b/.test(
                text,
            )
        ) {
            fuel = "Diesel";
        }

        let trans = "Automatic (AT / CVT)";
        if (
            /\b(l300|carry|gran max|traga|elf|civic type r|gr yaris|gr86|wrx)\b/.test(
                text,
            )
        ) {
            trans = "Manual (MT)";
        }

        return { fuel, trans };
    }

    function renderPowertrainControls(wheel) {
        const bodyOptions =
            wheel === "Roda 2" ? BODY_OPTIONS_2W : BODY_OPTIONS_4W;
        const fuelOptions =
            wheel === "Roda 2" ? FUEL_OPTIONS_2W : FUEL_OPTIONS_4W;
        const transOptions =
            wheel === "Roda 2" ? TRANS_OPTIONS_2W : TRANS_OPTIONS_4W;

        if (!bodyOptions.includes(currentBodyType))
            currentBodyType = bodyOptions[0];
        if (!fuelOptions.some((f) => f.value === currentFuelType))
            currentFuelType = fuelOptions[0].value;
        if (!transOptions.some((t) => t.value === currentTransmission))
            currentTransmission = transOptions[0].value;

        const bodyContainer = document.getElementById("bodyTypePillsContainer");
        if (bodyContainer) {
            bodyContainer.innerHTML = bodyOptions
                .map((b) => {
                    const active = currentBodyType === b;
                    const safeB = b.replace(/'/g, "\\'");
                    return `
                    <button type="button"
                            onclick="selectBodyType('${safeB}')"
                            class="min-h-[42px] px-4 py-2 rounded-xl border ${active ? "border-slate-950 bg-slate-950 text-amber-300 font-black shadow-sm" : "border-slate-300 bg-slate-50 hover:bg-white hover:border-slate-950 text-slate-800 font-bold"} text-xs transition-all cursor-pointer">
                        ${escapeHtml(b)}
                    </button>
                `;
                })
                .join("");
        }

        const fuelContainer = document.getElementById("fuelPillsContainer");
        if (fuelContainer) {
            fuelContainer.innerHTML = fuelOptions
                .map((f) => {
                    const active = currentFuelType === f.value;
                    return `
                    <button type="button"
                            onclick="selectFuelType('${f.value}')"
                            class="min-h-[54px] p-3.5 rounded-xl border ${active ? "border-slate-950 bg-slate-950 text-white shadow-sm" : "border-slate-300 bg-white hover:border-slate-600 text-slate-800"} text-left transition-all cursor-pointer">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black ${active ? "text-amber-300" : ""}">${escapeHtml(f.label)}</span>
                            ${active ? '<span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>' : ""}
                        </div>
                        <span class="block font-mono text-xs ${active ? "text-slate-200" : "text-slate-600"} mt-0.5">${escapeHtml(f.sub)}</span>
                    </button>
                `;
                })
                .join("");
        }

        const transContainer = document.getElementById(
            "transmissionPillsContainer",
        );
        if (transContainer) {
            transContainer.innerHTML = transOptions
                .map((t) => {
                    const active = currentTransmission === t.value;
                    return `
                    <button type="button"
                            onclick="selectTransmission('${t.value}')"
                            class="min-h-[46px] px-4 py-3 rounded-xl border ${active ? "border-slate-950 bg-slate-950 text-white shadow-sm" : "border-slate-300 bg-white hover:border-slate-600 text-slate-800"} flex items-center justify-between text-left transition-all cursor-pointer">
                        <span class="text-xs font-extrabold">${escapeHtml(t.label)}</span>
                        <span class="px-2.5 py-0.5 rounded ${active ? "bg-amber-400 text-slate-950" : "bg-slate-100 text-slate-700"} font-mono text-xs font-black">${escapeHtml(t.short)}</span>
                    </button>
                `;
                })
                .join("");
        }

        syncAllHiddenAndPreview();
    }

    function syncAllHiddenAndPreview() {
        document.getElementById("hiddenVehicleType").value = currentBodyType;
        document.getElementById("hiddenFuelType").value = currentFuelType;
        document.getElementById("hiddenTransmission").value =
            currentTransmission;

        if (currentWheelClass) {
            document.getElementById("previewClassBadge").textContent =
                currentWheelClass.toUpperCase() + " • " + currentBodyType;
        }

        const transObj = (
            currentWheelClass === "Roda 2" ? TRANS_OPTIONS_2W : TRANS_OPTIONS_4W
        ).find((t) => t.value === currentTransmission);
        const shortTrans = transObj ? transObj.short : currentTransmission;

        document.getElementById("previewPowertrainText").textContent =
            currentFuelType.toUpperCase() + " • " + shortTrans;
    }

    window.selectBodyType = function (bodyType) {
        currentBodyType = bodyType;
        if (currentWheelClass === "Roda 2" && selectedModelName) {
            const inferred = inferSmartSpecs(
                "",
                selectedModelName,
                bodyType,
                "Roda 2",
            );
            currentTransmission = inferred.trans;
        }
        renderPowertrainControls(currentWheelClass || "Roda 4");
    };

    window.selectFuelType = function (fuel) {
        currentFuelType = fuel;
        renderPowertrainControls(currentWheelClass || "Roda 4");
    };

    window.selectTransmission = function (trans) {
        currentTransmission = trans;
        renderPowertrainControls(currentWheelClass || "Roda 4");
    };

    function renderPaintSwatches() {
        const container = document.getElementById("paintSwatchContainer");
        const currentColor = document.getElementById("hiddenColor").value;
        if (!container) return;

        const swatchButtons = SWATCH_LIST.map((sw, idx) => {
            const isSelected = currentColor === sw.name;
            return `
                <button type="button"
                        data-swatch-idx="${idx}"
                        onclick="selectColorByIndex(${idx}, this)"
                        class="color-pill min-h-[42px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border ${isSelected ? "border-slate-950 bg-slate-950 text-amber-300 font-black shadow-sm" : "border-slate-300 bg-white text-slate-800 hover:border-slate-600 font-bold"} text-xs cursor-pointer transition-all">
                    <span class="w-4 h-4 rounded-full border shrink-0" style="background: ${sw.hex}; border-color: ${sw.border || "#cbd5e1"};"></span>
                    <span>${escapeHtml(sw.name)}</span>
                </button>
            `;
        }).join("");

        const customButton = `
            <button type="button"
                    id="btnCustomColorPill"
                    onclick="openCustomColorBox()"
                    class="color-pill min-h-[42px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dashed border-slate-400 bg-slate-50 hover:border-slate-950 text-slate-800 font-bold text-xs cursor-pointer transition-all">
                <span>+ Warna Custom...</span>
            </button>
        `;

        container.innerHTML = swatchButtons + customButton;
    }

    window.selectColorByIndex = function (idx, btn) {
        const sw = SWATCH_LIST[idx];
        if (!sw) return;

        const customBox = document.getElementById("customColorBox");
        if (customBox) customBox.classList.add("hidden");

        document.getElementById("hiddenColor").value = sw.name;
        document.getElementById("previewColorText").textContent =
            formatShortColor(sw.name);
        document.getElementById("previewColorDot").style.background = sw.hex;

        const glow = document.getElementById("previewAmbientGlow");
        if (glow)
            glow.style.background = sw.hex.includes("gradient")
                ? "#F59E0B"
                : sw.hex;

        document.querySelectorAll(".color-pill").forEach((p) => {
            if (p.id === "btnCustomColorPill") {
                p.className =
                    "color-pill min-h-[42px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dashed border-slate-400 bg-slate-50 hover:border-slate-950 text-slate-800 font-bold text-xs cursor-pointer transition-all";
            } else {
                p.className =
                    "color-pill min-h-[42px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-slate-800 hover:border-slate-600 font-bold text-xs cursor-pointer transition-all";
            }
        });
        if (btn) {
            btn.className =
                "color-pill min-h-[42px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 font-black shadow-sm text-xs cursor-pointer transition-all";
        }
    };

    window.openCustomColorBox = function () {
        const customBox = document.getElementById("customColorBox");
        if (customBox) customBox.classList.remove("hidden");

        document.querySelectorAll(".color-pill").forEach((p) => {
            p.className =
                "color-pill min-h-[42px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-slate-800 hover:border-slate-600 font-bold text-xs cursor-pointer transition-all";
        });
        const customBtn = document.getElementById("btnCustomColorPill");
        if (customBtn) {
            customBtn.className =
                "color-pill min-h-[42px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 font-black text-xs cursor-pointer transition-all";
        }
        window.syncCustomColor();
    };

    window.syncCustomColor = function () {
        const hex = document.getElementById("customColorPicker").value;
        const name =
            document.getElementById("customColorNameInput").value.trim() ||
            "Custom Paint";
        document.getElementById("hiddenColor").value = name;
        document.getElementById("previewColorText").textContent = name;
        document.getElementById("previewColorDot").style.background = hex;

        const glow = document.getElementById("previewAmbientGlow");
        if (glow) glow.style.background = hex;
    };

    window.selectPaintFinish = function (finishName, btn) {
        currentPaintFinish = finishName;
        document.getElementById("previewFinishText").textContent =
            finishName.toUpperCase();

        document.querySelectorAll(".finish-pill").forEach((p) => {
            p.className =
                "finish-pill min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-slate-800 hover:border-slate-600 font-bold text-xs cursor-pointer transition-all inline-flex items-center gap-1.5";
        });
        if (btn) {
            btn.className =
                "finish-pill min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 font-black shadow-xs text-xs cursor-pointer transition-all inline-flex items-center gap-1.5";
        }
    };

    function renderQuickNoteTags(wheel) {
        const container = document.getElementById("quickNoteTagsContainer");
        if (!container) return;

        const tags = wheel === "Roda 2" ? QUICK_TAGS_2W : QUICK_TAGS_4W;
        container.innerHTML = tags
            .map((tag) => {
                const safeTag = tag.replace(/'/g, "\\'");
                return `
                <button type="button"
                        onclick="toggleQuickNoteTag('${safeTag}', this)"
                        class="note-tag-pill min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-300 bg-slate-50 hover:border-slate-950 hover:bg-white text-xs font-bold text-slate-800 cursor-pointer transition-all">
                    + ${escapeHtml(tag)}
                </button>
            `;
            })
            .join("");
    }

    window.toggleQuickNoteTag = function (tagText, btn) {
        const input = document.getElementById("notesInput");
        if (!input) return;

        const parts = input.value
            .split(",")
            .map((s) => s.trim())
            .filter(Boolean);
        const idx = parts.findIndex(
            (p) => p.toLowerCase() === tagText.toLowerCase(),
        );
        if (idx >= 0) {
            parts.splice(idx, 1);
            if (btn) {
                btn.className =
                    "note-tag-pill min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-300 bg-slate-50 hover:border-slate-950 hover:bg-white text-xs font-bold text-slate-800 cursor-pointer transition-all";
                btn.textContent = "+ " + tagText;
            }
        } else {
            parts.push(tagText);
            if (btn) {
                btn.className =
                    "note-tag-pill min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 text-xs font-extrabold cursor-pointer transition-all";
                btn.textContent = "✓ " + tagText;
            }
        }
        input.value = parts.join(", ");
    };

    window.appendQuickComplaint = function (text) {
        const el = document.getElementById("complaintInput");
        if (!el) return;
        const current = el.value.trim();
        if (current.toLowerCase().includes(text.toLowerCase())) return;
        el.value = current !== "" ? current + ", " + text : text;
    };

    window.formatOdometerInput = function (el) {
        const digits = el.value.replace(/\D/g, "");
        el.value = digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, ".") : "";
    };

    function refreshQuotaBadgesFromState() {
        if (!TODAY_QUOTA) return;
        const isOpen = Boolean(TODAY_QUOTA.is_open ?? true);
        const sLeft = Number(TODAY_QUOTA.sisa_servis ?? 0);
        const kLeft = Number(TODAY_QUOTA.sisa_kombo ?? 0);
        const cUsed = Number(TODAY_QUOTA.terpakai_cuci ?? 0);

        const nServis = document.getElementById("noticeSisaServis");
        const nKombo = document.getElementById("noticeSisaKombo");
        const nCuci = document.getElementById("noticeCuciStatus");
        if (nServis) nServis.textContent = sLeft;
        if (nKombo) nKombo.textContent = kLeft;
        if (nCuci)
            nCuci.textContent = isOpen
                ? `Tanpa Batas (${cUsed} unit)`
                : "Tutup";

        const bCuci = document.getElementById("badgeQuotaCuci");
        if (bCuci) {
            const ok = canAcceptService("Cuci");
            bCuci.textContent = ok
                ? `TANPA BATAS (${cUsed} UNIT)`
                : "BENGKEL TUTUP";
            bCuci.className = `px-2.5 py-0.5 rounded ${ok ? "bg-emerald-500/25 text-emerald-200 border-emerald-400/40" : "bg-rose-500/25 text-rose-200 border-rose-400/40"} border font-mono text-xs font-black uppercase`;
        }

        const bServis = document.getElementById("badgeQuotaServis");
        if (bServis) {
            const ok = canAcceptService("Servis");
            bServis.textContent = ok
                ? `SISA ${sLeft} SLOT`
                : isOpen
                  ? "KUOTA PENUH"
                  : "BENGKEL TUTUP";
            bServis.className = `px-2.5 py-0.5 rounded ${ok ? "bg-blue-50 text-blue-800 border-blue-300" : "bg-rose-50 text-rose-800 border-rose-300"} border font-mono text-xs font-black uppercase`;
        }

        const bKombo = document.getElementById("badgeQuotaKombo");
        if (bKombo) {
            const ok = canAcceptService("Kombo");
            bKombo.textContent = ok
                ? `SISA ${kLeft} SLOT`
                : isOpen
                  ? "KUOTA PENUH"
                  : "BENGKEL TUTUP";
            bKombo.className = `px-2.5 py-0.5 rounded ${ok ? "bg-indigo-50 text-indigo-800 border-indigo-300" : "bg-rose-50 text-rose-800 border-rose-300"} border font-mono text-xs font-black uppercase`;
        }
    }

    function applyServiceCardsAvailability() {
        const is2W = currentWheelClass === "Roda 2";
        const rules = {
            Cuci: canAcceptService("Cuci"),
            Servis: !is2W && canAcceptService("Servis"),
            Kombo: !is2W && canAcceptService("Kombo"),
        };

        const cardMap = {
            Cuci: "cardCuci",
            Servis: "cardServis",
            Kombo: "cardKombo",
        };
        Object.keys(cardMap).forEach((key) => {
            const cEl = document.getElementById(cardMap[key]);
            if (!cEl) return;
            if (rules[key]) {
                cEl.style.opacity = "1";
                cEl.style.pointerEvents = "auto";
            } else {
                cEl.style.opacity = "0.4";
                cEl.style.pointerEvents = "none";
            }
        });

        if (!rules[currentServiceType]) {
            const fallback = ["Cuci", "Servis", "Kombo"].find((k) => rules[k]);
            if (fallback) {
                window.selectServiceType(fallback, true);
            }
        }
    }

    window.selectServiceType = function (srv, force = false) {
        if (currentWheelClass === "Roda 2" && srv !== "Cuci") return;
        if (!force && !canAcceptService(srv)) return;

        currentServiceType = srv;

        const radioMap = {
            Cuci: "radioCuci",
            Servis: "radioServis",
            Kombo: "radioKombo",
        };
        const cardMap = {
            Cuci: "cardCuci",
            Servis: "cardServis",
            Kombo: "cardKombo",
        };

        Object.keys(cardMap).forEach((key) => {
            const cEl = document.getElementById(cardMap[key]);
            const rEl = document.getElementById(radioMap[key]);
            if (!cEl || !rEl) return;
            const descEl = cEl.querySelector(".service-card-desc");

            if (key === srv) {
                rEl.checked = true;
                cEl.className =
                    "service-card cursor-pointer p-4 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white flex flex-col justify-between gap-2.5 transition-all shadow-md";
                if (descEl)
                    descEl.className =
                        "service-card-desc text-xs text-slate-200 mt-1";
            } else {
                rEl.checked = false;
                cEl.className =
                    "service-card cursor-pointer p-4 rounded-2xl border-2 border-slate-300 bg-white hover:border-slate-950 text-slate-900 flex flex-col justify-between gap-2.5 transition-all";
                if (descEl)
                    descEl.className =
                        "service-card-desc text-xs text-slate-600 mt-1";
            }
        });

        window.syncCustomerAndServicePreview();
    };

    window.syncCustomerAndServicePreview = function () {
        const custName = (
            document.getElementById("inputCustomer")?.value || ""
        ).trim();
        const prevCust = document.getElementById("previewCustomerName");
        const prevSrv = document.getElementById("previewServiceBadge");

        if (prevCust) {
            prevCust.textContent =
                custName !== "" ? custName : "Pelanggan Umum";
        }
        if (prevSrv) {
            prevSrv.textContent = currentServiceType.toUpperCase();
        }
    };

    function updateReadinessAndStepper() {
        const plate = document.getElementById("plateInput").value.trim();
        const wheel = document.getElementById("hiddenWheelType").value.trim();
        const brand = document.getElementById("hiddenBrand").value.trim();
        const model = document.getElementById("hiddenVehicleName").value.trim();
        const year = document.getElementById("hiddenYear").value.trim();

        let score = 0;
        const missing = [];
        if (plate !== "") score += 20;
        else missing.push("Pelat Nomor");
        if (wheel !== "") score += 20;
        else missing.push("Kategori Roda");
        if (brand !== "" && model !== "") score += 25;
        else missing.push("Merek & Model");
        if (year !== "") score += 15;
        else missing.push("Tahun Perakitan");
        if (currentServiceType !== "") score += 20;

        document.getElementById("readinessPercentText").textContent =
            score + "%";
        document.getElementById("readinessBarFill").style.width = score + "%";

        const hintEl = document.getElementById("formChecklistHint");
        if (hintEl) {
            if (missing.length === 0) {
                hintEl.innerHTML =
                    '<span class="text-emerald-700 font-extrabold">✓ Data lengkap — tiket siap diterbitkan ke antrean bengkel!</span>';
            } else {
                hintEl.textContent = "Belum diisi: " + missing.join(", ");
            }
        }

        setStepState(
            "stepPill01",
            "stepDot01",
            wheel !== "" && plate !== "",
            true,
        );
        setStepState(
            "stepPill02",
            "stepDot02",
            brand !== "" && model !== "",
            wheel !== "",
        );
        setStepState(
            "stepPill03",
            "stepDot03",
            brand !== "" && model !== "",
            brand !== "" && model !== "",
        );
        setStepState(
            "stepPill04",
            "stepDot04",
            year !== "",
            brand !== "" && model !== "",
        );
        setStepState(
            "stepPill05",
            "stepDot05",
            year !== "" && currentServiceType !== "",
            year !== "",
        );
    }

    function setStepState(pillId, dotId, isDone, isActive) {
        const pill = document.getElementById(pillId);
        const dot = document.getElementById(dotId);
        if (!pill || !dot) return;

        if (isDone) {
            pill.className =
                "px-3 py-2.5 rounded-xl bg-emerald-500/20 border border-emerald-400/50 text-emerald-200 font-black flex items-center justify-between transition-all";
            dot.className = "w-2 h-2 rounded-full bg-emerald-400";
        } else if (isActive) {
            pill.className =
                "px-3 py-2.5 rounded-xl bg-white/15 border border-amber-400/60 text-amber-200 font-black flex items-center justify-between transition-all";
            dot.className = "w-2 h-2 rounded-full bg-amber-400 animate-pulse";
        } else {
            pill.className =
                "px-3 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-slate-300 font-bold flex items-center justify-between transition-all";
            dot.className = "w-2 h-2 rounded-full bg-slate-500";
        }
    }

    window.selectWheelClass = function (wheel, resetSelection = true) {
        currentWheelClass = wheel;
        document.getElementById("hiddenWheelType").value = wheel;

        const promptBox = document.getElementById("wheelSelectionPrompt");
        const wrapper = document.getElementById("configuratorDetailsWrapper");
        if (promptBox) promptBox.classList.add("hidden");
        if (wrapper && wrapper.classList.contains("hidden")) {
            wrapper.classList.remove("hidden");
            wrapper.classList.add("animate-reveal");
        }

        const btn4 = document.getElementById("btnClass4W");
        const btn2 = document.getElementById("btnClass2W");
        const bdg4 = document.getElementById("badgeClass4W");
        const bdg2 = document.getElementById("badgeClass2W");
        const ico4 = document.getElementById("iconBox4W");
        const ico2 = document.getElementById("iconBox2W");
        const svg4 = document.getElementById("previewSvg4W");
        const svg2 = document.getElementById("previewSvg2W");
        const srvRule = document.getElementById("serviceRuleBadge");

        if (wheel === "Roda 4") {
            btn4.className =
                "group min-h-[82px] p-5 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white shadow-xl text-left flex items-center justify-between gap-3 transition-all cursor-pointer";
            btn4.querySelector(".wheel-card-title").className =
                "wheel-card-title block text-sm md:text-base font-black text-white uppercase mt-0.5";
            btn4.querySelector(".wheel-card-desc").className =
                "wheel-card-desc block text-xs text-slate-200 mt-0.5";
            ico4.className =
                "w-12 h-12 rounded-2xl bg-white/10 border border-amber-400/40 flex items-center justify-center text-amber-300 shrink-0";
            bdg4.className =
                "px-3 py-1 rounded-lg bg-amber-400 text-slate-950 font-mono text-xs font-black uppercase";
            bdg4.textContent = "AKTIF";

            btn2.className =
                "group min-h-[82px] p-5 rounded-2xl border-2 border-slate-300 bg-white hover:border-slate-950 text-left flex items-center justify-between gap-3 transition-all cursor-pointer";
            btn2.querySelector(".wheel-card-title").className =
                "wheel-card-title block text-sm md:text-base font-black text-slate-950 uppercase mt-0.5";
            btn2.querySelector(".wheel-card-desc").className =
                "wheel-card-desc block text-xs text-slate-600 mt-0.5";
            ico2.className =
                "w-12 h-12 rounded-2xl bg-slate-100 group-hover:bg-slate-950 border border-slate-300 flex items-center justify-center text-slate-800 group-hover:text-amber-300 shrink-0 transition-colors";
            bdg2.className =
                "px-3 py-1 rounded-lg border border-slate-300 bg-slate-50 text-slate-700 font-mono text-xs font-black uppercase";
            bdg2.textContent = "PILIH";

            if (svg4) svg4.classList.remove("hidden");
            if (svg2) svg2.classList.add("hidden");
            document.getElementById("previewWheelSubtitle").textContent =
                "4-WHEEL FULL PIT • MOBIL";
            if (srvRule) srvRule.textContent = "4 RODA: CUCI / SERVIS / KOMBO";

            if (resetSelection) {
                currentBodyType = "MPV";
                currentFuelType = "Bensin";
                currentTransmission = "Automatic (AT / CVT)";
            }
        } else {
            btn2.className =
                "group min-h-[82px] p-5 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white shadow-xl text-left flex items-center justify-between gap-3 transition-all cursor-pointer";
            btn2.querySelector(".wheel-card-title").className =
                "wheel-card-title block text-sm md:text-base font-black text-white uppercase mt-0.5";
            btn2.querySelector(".wheel-card-desc").className =
                "wheel-card-desc block text-xs text-slate-200 mt-0.5";
            ico2.className =
                "w-12 h-12 rounded-2xl bg-white/10 border border-amber-400/40 flex items-center justify-center text-amber-300 shrink-0";
            bdg2.className =
                "px-3 py-1 rounded-lg bg-amber-400 text-slate-950 font-mono text-xs font-black uppercase";
            bdg2.textContent = "AKTIF";

            btn4.className =
                "group min-h-[82px] p-5 rounded-2xl border-2 border-slate-300 bg-white hover:border-slate-950 text-left flex items-center justify-between gap-3 transition-all cursor-pointer";
            btn4.querySelector(".wheel-card-title").className =
                "wheel-card-title block text-sm md:text-base font-black text-slate-950 uppercase mt-0.5";
            btn4.querySelector(".wheel-card-desc").className =
                "wheel-card-desc block text-xs text-slate-600 mt-0.5";
            ico4.className =
                "w-12 h-12 rounded-2xl bg-slate-100 group-hover:bg-slate-950 border border-slate-300 flex items-center justify-center text-slate-800 group-hover:text-amber-300 shrink-0 transition-colors";
            bdg4.className =
                "px-3 py-1 rounded-lg border border-slate-300 bg-slate-50 text-slate-700 font-mono text-xs font-black uppercase";
            bdg4.textContent = "PILIH";

            if (svg2) svg2.classList.remove("hidden");
            if (svg4) svg4.classList.add("hidden");
            document.getElementById("previewWheelSubtitle").textContent =
                "2-WHEEL EXPRESS • MOTOR";

            window.selectServiceType("Cuci", true);
            if (srvRule) srvRule.textContent = "2 RODA: KHUSUS CUCI KENDARAAN";

            if (resetSelection) {
                currentBodyType = "Matic / Skutik";
                currentFuelType = "Bensin";
                currentTransmission = "Matic (CVT)";
            }
        }

        if (resetSelection) {
            selectedBrandObj = null;
            selectedModelName = "";
            document.getElementById("hiddenBrand").value = "";
            document.getElementById("hiddenVehicleName").value = "";
            document.getElementById("previewBrandText").textContent = "-";
            document.getElementById("previewModelTitle").textContent =
                "PILIH MEREK & MODEL";
            document.getElementById("previewStatusText").textContent = "-";
            document.getElementById("previewStatusText").className =
                "font-mono text-xs text-slate-300 font-bold";
        }

        applyServiceCardsAvailability();
        renderPowertrainControls(wheel);
        renderQuickNoteTags(wheel);
        window.renderBrandAndModelGrid();
        window.syncCustomerAndServicePreview();
        updateReadinessAndStepper();
    };

    window.setRegionFilter = function (region, btn) {
        currentRegion = region;
        document.querySelectorAll(".region-pill").forEach((p) => {
            p.className =
                "region-pill min-h-[38px] px-3.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 font-mono text-xs font-bold uppercase cursor-pointer";
        });
        if (btn) {
            btn.className =
                "region-pill min-h-[38px] px-3.5 py-1.5 rounded-xl bg-slate-950 text-amber-300 font-mono text-xs font-black uppercase cursor-pointer shadow-xs";
        }
        window.renderBrandAndModelGrid();
    };

    window.resetCatalogFilter = function () {
        document.getElementById("vehicleSearchInput").value = "";
        window.setRegionFilter("ALL", document.querySelector(".region-pill"));
    };

    function matchRegionCode(code, filterRegion) {
        if (filterRegion === "ALL") return true;
        if (filterRegion === "JPN") return code === "JPN";
        if (filterRegion === "KOR_CHN") return code === "KOR" || code === "CHN";
        if (filterRegion === "EUR_USA") return code === "EUR" || code === "USA";
        return true;
    }

    window.renderBrandAndModelGrid = function () {
        const keyword = document
            .getElementById("vehicleSearchInput")
            .value.trim()
            .toLowerCase();
        const brandGrid = document.getElementById("brandGridContainer");
        const modelGrid = document.getElementById("modelGridContainer");

        const filteredBrands = CATALOG_DATA.filter((b) => {
            if (b.wheel !== currentWheelClass) return false;
            if (!matchRegionCode(b.code, currentRegion)) return false;
            if (keyword === "") return true;
            const matchBrand =
                b.brand.toLowerCase().includes(keyword) ||
                b.origin.toLowerCase().includes(keyword);
            const matchModel = b.models.some((m) =>
                m.name.toLowerCase().includes(keyword),
            );
            return matchBrand || matchModel;
        });

        document.getElementById("brandCountLabel").textContent =
            filteredBrands.length + " PABRIKAN";

        brandGrid.innerHTML = filteredBrands
            .map((b) => {
                const isSelected =
                    selectedBrandObj && selectedBrandObj.brand === b.brand;
                return `
                <button type="button"
                        onclick="selectBrand('${b.brand.replace(/'/g, "\\'")}')"
                        class="min-h-[76px] p-3.5 rounded-xl border ${isSelected ? "border-slate-950 bg-slate-950 text-white shadow-md ring-2 ring-amber-400/50" : "border-slate-300 bg-white hover:border-slate-950 text-slate-900"} text-left transition-all cursor-pointer">
                    <div class="flex items-center justify-between font-mono text-xs ${isSelected ? "text-amber-300" : "text-slate-600"}">
                        <span>${escapeHtml(b.code)} • ${b.roda}W</span>
                        <span>${b.models.length}</span>
                    </div>
                    <span class="block text-xs md:text-sm font-black tracking-wide mt-1 truncate">${escapeHtml(b.brand)}</span>
                    <span class="block text-xs ${isSelected ? "text-slate-200" : "text-slate-600"} truncate mt-0.5">${escapeHtml(b.origin)}</span>
                </button>
            `;
            })
            .join("");

        let modelsToShow = [];
        if (selectedBrandObj) {
            modelsToShow = selectedBrandObj.models
                .filter(
                    (m) =>
                        keyword === "" ||
                        m.name.toLowerCase().includes(keyword) ||
                        selectedBrandObj.brand.toLowerCase().includes(keyword),
                )
                .map((m) => ({
                    ...m,
                    brand: selectedBrandObj.brand,
                    origin: selectedBrandObj.origin,
                }));
            document.getElementById("modelCountLabel").textContent =
                selectedBrandObj.brand + " (" + modelsToShow.length + " MODEL)";
        } else if (keyword !== "") {
            filteredBrands.forEach((b) => {
                b.models.forEach((m) => {
                    if (
                        m.name.toLowerCase().includes(keyword) ||
                        b.brand.toLowerCase().includes(keyword)
                    ) {
                        modelsToShow.push({
                            ...m,
                            brand: b.brand,
                            origin: b.origin,
                        });
                    }
                });
            });
            document.getElementById("modelCountLabel").textContent =
                modelsToShow.length + " HASIL PENCARIAN";
        } else {
            document.getElementById("modelCountLabel").textContent =
                "PILIH PABRIKAN DI ATAS";
            modelGrid.innerHTML = `
                <div class="col-span-full p-4 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center text-xs md:text-sm font-medium text-slate-700">
                    Klik salah satu kotak merek/pabrikan di atas untuk menampilkan daftar model kendaraan.
                </div>
            `;
            return;
        }

        if (modelsToShow.length === 0) {
            modelGrid.innerHTML = `
                <div class="col-span-full p-4 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center text-xs md:text-sm font-medium text-slate-700">
                    Model tidak ditemukan di daftar. Klik tombol input manual di bawah untuk mengetik unit pelanggan.
                </div>
            `;
            return;
        }

        modelGrid.innerHTML = modelsToShow
            .map((m) => {
                const active = selectedModelName === m.name;
                const safeBrand = m.brand.replace(/'/g, "\\'");
                const safeModel = m.name.replace(/'/g, "\\'");
                const safeBody = m.body.replace(/'/g, "\\'");
                return `
                <button type="button"
                        onclick="selectModel('${safeBrand}', '${safeModel}', '${safeBody}')"
                        class="min-h-[60px] p-3.5 rounded-xl border ${active ? "border-slate-950 bg-amber-50 text-slate-950 font-black shadow-xs ring-2 ring-amber-400" : "border-slate-300 bg-white hover:border-slate-950 text-slate-900"} text-left flex items-center justify-between gap-2 transition-all cursor-pointer">
                    <div>
                        <span class="block text-xs md:text-sm font-extrabold">${escapeHtml(m.name)}</span>
                        <span class="block font-mono text-xs text-slate-600 mt-0.5">${escapeHtml(m.brand)} • ${escapeHtml(m.origin)}</span>
                    </div>
                    <span class="px-2.5 py-1 rounded ${active ? "bg-slate-950 text-amber-300" : "bg-slate-900 text-white"} font-mono text-xs font-black shrink-0">${escapeHtml(m.body)}</span>
                </button>
            `;
            })
            .join("");
    };

    window.selectBrand = function (brandName) {
        selectedBrandObj =
            CATALOG_DATA.find(
                (b) => b.brand === brandName && b.wheel === currentWheelClass,
            ) || null;
        document.getElementById("hiddenBrand").value = brandName;
        document.getElementById("previewBrandText").textContent = brandName;
        window.renderBrandAndModelGrid();
        updateReadinessAndStepper();
    };

    window.selectModel = function (brandName, modelName, bodyType) {
        selectedModelName = modelName;
        document.getElementById("hiddenBrand").value = brandName;
        document.getElementById("hiddenVehicleName").value = modelName;

        document.getElementById("previewBrandText").textContent = brandName;
        document.getElementById("previewModelTitle").textContent = modelName;
        document.getElementById("previewStatusText").textContent = "VERIFIED ✓";
        document.getElementById("previewStatusText").className =
            "font-mono text-xs text-emerald-300 font-black";

        currentBodyType = bodyType;
        const smart = inferSmartSpecs(
            brandName,
            modelName,
            bodyType,
            currentWheelClass,
        );
        currentFuelType = smart.fuel;
        currentTransmission = smart.trans;

        const badge = document.getElementById("smartSpecBadge");
        if (badge) {
            badge.textContent = "AUTO: " + smart.fuel.toUpperCase() + " ✓";
            badge.className =
                "px-3 py-1 rounded-full bg-emerald-950 border border-emerald-500/50 font-mono text-xs font-black text-emerald-200 uppercase";
        }

        renderPowertrainControls(currentWheelClass);
        window.renderBrandAndModelGrid();
        updateReadinessAndStepper();
    };

    window.syncManualInput = function () {
        const b = document
            .getElementById("manualBrandInput")
            .value.trim()
            .toUpperCase();
        const m = document.getElementById("manualModelInput").value.trim();

        if (b !== "") {
            document.getElementById("hiddenBrand").value = b;
            document.getElementById("previewBrandText").textContent = b;
        }
        if (m !== "") {
            selectedModelName = m;
            document.getElementById("hiddenVehicleName").value = m;
            document.getElementById("previewModelTitle").textContent = m;
            document.getElementById("previewStatusText").textContent =
                "CUSTOM ✓";
            document.getElementById("previewStatusText").className =
                "font-mono text-xs text-amber-300 font-black";

            const smart = inferSmartSpecs(
                b,
                m,
                currentBodyType,
                currentWheelClass,
            );
            currentFuelType = smart.fuel;
            currentTransmission = smart.trans;
            renderPowertrainControls(currentWheelClass);
        }
        updateReadinessAndStepper();
    };

    window.selectYear = function (yr, btn) {
        if (!yr) return;
        const numYear = parseInt(yr, 10);
        document.getElementById("hiddenYear").value = yr;
        document.getElementById("previewYearText").textContent = yr;

        const genBadge = document.getElementById("yearGenerationBadge");
        if (genBadge && !isNaN(numYear)) {
            let label = "";
            if (numYear >= 2024) label = "UNIT BARU / GARANSI PABRIK";
            else if (numYear >= 2019) label = "GENERASI MODERN";
            else if (numYear >= 2010) label = "PERAWATAN BERKALA / TUNE-UP";
            else label = "UNIT KLASIK / KOLEKSI";

            genBadge.textContent = label;
            genBadge.classList.remove("hidden");
        }

        document.querySelectorAll(".year-pill").forEach((p) => {
            p.className =
                "year-pill min-h-[44px] py-2.5 px-2 rounded-xl border bg-white text-slate-800 border-slate-300 hover:border-slate-950 font-bold font-mono text-xs text-center cursor-pointer transition-all";
        });
        if (btn) {
            btn.className =
                "year-pill min-h-[44px] py-2.5 px-2 rounded-xl border bg-slate-950 text-amber-300 border-slate-950 font-black font-mono text-xs text-center shadow-md cursor-pointer transition-all";
            document.getElementById("fullYearSelect").value = "";
        }
        updateReadinessAndStepper();
    };

    window.openWalkinTutorial = function () {
        const modal = document.getElementById("walkinTutorialModal");
        if (!modal) return;
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    };

    window.closeWalkinTutorial = function () {
        const modal = document.getElementById("walkinTutorialModal");
        if (!modal) return;
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    };

    async function pollLiveQuota() {
        if (document.hidden || isQuotaPolling || !CFG.quotaLiveUrl) return;
        isQuotaPolling = true;
        try {
            const res = await fetch(CFG.quotaLiveUrl, {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            });
            if (!res.ok) return;
            const data = await res.json();
            if (!data.ok || !data.quota) return;

            TODAY_QUOTA = data.quota;
            refreshQuotaBadgesFromState();
            applyServiceCardsAvailability();
        } catch (e) {
            // Silent retry on next interval
        } finally {
            isQuotaPolling = false;
        }
    }

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            window.closeWalkinTutorial();
        }
    });

    document.addEventListener("visibilitychange", function () {
        if (!document.hidden) {
            pollLiveQuota();
        }
    });

    document.addEventListener("DOMContentLoaded", function () {
        const form = document.getElementById("walkinConfiguratorForm");
        if (form) {
            form.addEventListener("submit", function (e) {
                const plate = document
                    .getElementById("plateInput")
                    .value.trim();
                const wheel = document
                    .getElementById("hiddenWheelType")
                    .value.trim();
                const brand = document
                    .getElementById("hiddenBrand")
                    .value.trim();
                const model = document
                    .getElementById("hiddenVehicleName")
                    .value.trim();
                const year = document.getElementById("hiddenYear").value.trim();

                let errMsg = "";
                if (!plate)
                    errMsg =
                        "Nomor polisi / plat kendaraan wajib diisi terlebih dahulu.";
                else if (!wheel)
                    errMsg =
                        "Silakan pilih kategori Roda Empat (Mobil) atau Roda Dua (Motor).";
                else if (!brand || !model)
                    errMsg =
                        "Silakan pilih Merek & Model kendaraan dari katalog (atau isi manual).";
                else if (!year)
                    errMsg =
                        "Silakan pilih Tahun Perakitan kendaraan pada bagian 04.";
                else if (!canAcceptService(currentServiceType)) {
                    errMsg = `Kuota layanan "${currentServiceType}" untuk hari ini sudah PENUH atau bengkel sedang ditutup oleh Super Admin.`;
                }

                if (errMsg !== "") {
                    e.preventDefault();
                    const alertBox = document.getElementById(
                        "clientValidationAlert",
                    );
                    document.getElementById(
                        "clientValidationMessage",
                    ).textContent = errMsg;
                    alertBox.classList.remove("hidden");
                    alertBox.classList.add("flex");
                    alertBox.scrollIntoView({
                        behavior: "smooth",
                        block: "center",
                    });
                    return;
                }

                const notesEl = document.getElementById("notesInput");
                const odoEl = document.getElementById("odometerInput");
                const extraMeta = [];

                if (
                    currentPaintFinish &&
                    currentPaintFinish !== "Glossy / Metalik"
                ) {
                    extraMeta.push("Cat: " + currentPaintFinish);
                }
                if (odoEl && odoEl.value.trim() !== "") {
                    extraMeta.push("Odo: " + odoEl.value.trim() + " KM");
                }

                if (extraMeta.length > 0 && notesEl) {
                    const rawNote = notesEl.value.trim();
                    const prefix = "[" + extraMeta.join(" • ") + "]";
                    if (!rawNote.startsWith("[")) {
                        notesEl.value =
                            rawNote !== "" ? prefix + " " + rawNote : prefix;
                    }
                }

                document
                    .querySelectorAll(".js-walkin-submit")
                    .forEach((btn) => {
                        btn.disabled = true;
                        btn.classList.add("opacity-70", "cursor-not-allowed");
                        btn.textContent = "Menerbitkan Tiket Walk-In...";
                    });
            });
        }

        renderPaintSwatches();

        const initialSwatchIdx = SWATCH_LIST.findIndex(
            (s) => s.name === (CFG.oldColor || ""),
        );
        if (initialSwatchIdx >= 0) {
            const btn = document.querySelector(
                `.color-pill[data-swatch-idx="${initialSwatchIdx}"]`,
            );
            window.selectColorByIndex(initialSwatchIdx, btn);
        }

        if (CFG.oldPlate) {
            window.syncLivePlate(CFG.oldPlate);
        }

        if (CFG.oldYear) {
            const yrBtn = document.querySelector(
                `.year-pill[data-year="${CFG.oldYear}"]`,
            );
            window.selectYear(CFG.oldYear, yrBtn);
        }

        if (CFG.oldWheel === "Roda 4" || CFG.oldWheel === "Roda 2") {
            if (CFG.oldBrand) {
                selectedBrandObj =
                    CATALOG_DATA.find(
                        (b) =>
                            b.brand === CFG.oldBrand &&
                            b.wheel === CFG.oldWheel,
                    ) || null;
            }
            window.selectWheelClass(CFG.oldWheel, false);
        }

        refreshQuotaBadgesFromState();
        window.selectServiceType(CFG.oldService || "Cuci", true);
        applyServiceCardsAvailability();
        updateReadinessAndStepper();

        setInterval(pollLiveQuota, 6000);
    });
})();
