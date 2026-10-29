import L from "leaflet";
import "leaflet/dist/leaflet.css";
import { readSheet } from "read-excel-file/universal";

const mapElement = document.getElementById("adminLeafletMap");

if (mapElement) {
    const map = L.map(mapElement, {
        scrollWheelZoom: false,
        zoomControl: true,
    }).setView([-1.2, 120.1], 7);

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 18,
        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    L.control.scale({ imperial: false }).addTo(map);

    const locations = JSON.parse(mapElement.dataset.mapLocations || "[]");
    const bounds = [];

    locations.forEach((location) => {
        const point = [location.latitude, location.longitude];
        const marker = L.circleMarker(point, {
            radius: 7,
            color: "#ffffff",
            weight: 2,
            fillColor: "#2563eb",
            fillOpacity: 0.95,
        }).addTo(map);
        const popup = document.createElement("div");
        const name = document.createElement("strong");
        name.textContent = location.name;
        popup.append(name);

        if (location.organization) {
            const organization = document.createElement("div");
            organization.textContent = location.organization;
            popup.append(organization);
        }

        const email = document.createElement("div");
        email.textContent = location.email;
        popup.append(email);
        marker.bindPopup(popup);
        bounds.push(point);
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [24, 24], maxZoom: 12 });
    }

    window.setTimeout(() => map.invalidateSize(), 150);
}

const publicChartColors = [
    "#2864e8",
    "#13a89e",
    "#f59e0b",
    "#e85d75",
    "#805ad5",
    "#20a464",
    "#f97316",
    "#0891b2",
    "#a855f7",
    "#64748b",
    "#dc2626",
    "#65a30d",
    "#0f766e",
];

const publicSvgElement = (name, attributes = {}) => {
    const element = document.createElementNS("http://www.w3.org/2000/svg", name);
    Object.entries(attributes).forEach(([key, value]) =>
        element.setAttribute(key, String(value)),
    );
    return element;
};

const formatPublicChartValue = (value) =>
    new Intl.NumberFormat("id-ID", { maximumFractionDigits: 2 }).format(value);

document.querySelectorAll("[data-public-chart]").forEach((container) => {
    const data = JSON.parse(container.dataset.chart);
    const svg = container.querySelector("svg");
    const legend = container.querySelector(".public-chart-legend");
    const chartType = container.dataset.chartType;
    const regions = data.regions.filter(
        (entry) => Number.isFinite(Number(entry.value)),
    );
    const history = data.history.filter(
        (entry) => Number.isFinite(Number(entry.total)),
    );
    const showEmpty = () => {
        const message = publicSvgElement("text", {
            x: 450,
            y: 150,
            "text-anchor": "middle",
        });
        message.textContent = "Nilai belum tersedia untuk grafik ini.";
        svg.append(message);
    };
    const addLegend = (entries, total) => {
        entries.forEach((entry, index) => {
            const item = document.createElement("li");
            const swatch = document.createElement("span");
            swatch.className = "public-chart-swatch";
            swatch.style.backgroundColor =
                publicChartColors[index % publicChartColors.length];
            const label = document.createElement("span");
            const percent =
                total > 0 ? ` (${formatPublicChartValue((entry.value / total) * 100)}%)` : "";
            label.textContent = `${entry.name}: ${formatPublicChartValue(entry.value)}${percent}`;
            item.append(swatch, label);
            legend.append(item);
        });
    };

    if (chartType === "line") {
        if (history.length === 0) {
            showEmpty();
            return;
        }

        const width = 900, height = 300, left = 78, right = 34, top = 34, bottom = 54;
        const plotWidth = width - left - right, plotHeight = height - top - bottom;
        const values = history.map((entry) => Number(entry.total));
        const min = Math.min(0, ...values), max = Math.max(0, ...values);
        const range = max - min || 1;
        const x = (index) =>
            history.length === 1
                ? left + plotWidth / 2
                : left + (index / (history.length - 1)) * plotWidth;
        const y = (value) => top + ((max - value) / range) * plotHeight;

        for (let tick = 0; tick <= 4; tick += 1) {
            const value = max - (range * tick) / 4;
            const position = top + (plotHeight * tick) / 4;
            svg.append(
                publicSvgElement("line", {
                    x1: left,
                    y1: position,
                    x2: width - right,
                    y2: position,
                    class: "public-chart-grid",
                }),
            );
            const label = publicSvgElement("text", {
                x: left - 10,
                y: position + 4,
                "text-anchor": "end",
            });
            label.textContent = formatPublicChartValue(value);
            svg.append(label);
        }

        if (history.length > 1) {
            svg.append(
                publicSvgElement("path", {
                    d: history
                        .map(
                            (entry, index) =>
                                `${index === 0 ? "M" : "L"} ${x(index)} ${y(Number(entry.total))}`,
                        )
                        .join(" "),
                    class: "public-chart-line",
                }),
            );
        }

        history.forEach((entry, index) => {
            const cx = x(index), cy = y(Number(entry.total));
            const point = publicSvgElement("circle", {
                cx,
                cy,
                r: 7,
                class: "public-chart-point",
            });
            const title = publicSvgElement("title");
            title.textContent = `${entry.year}: ${formatPublicChartValue(Number(entry.total))}`;
            point.append(title);
            svg.append(point);
            const value = publicSvgElement("text", {
                x: cx,
                y: cy - 14,
                "text-anchor": "middle",
                class: "public-chart-value",
            });
            value.textContent = formatPublicChartValue(Number(entry.total));
            svg.append(value);
            const year = publicSvgElement("text", {
                x: cx,
                y: height - 18,
                "text-anchor": "middle",
            });
            year.textContent = String(entry.year);
            svg.append(year);
        });
    } else if (chartType === "bar") {
        if (regions.length === 0) {
            showEmpty();
            return;
        }

        const width = 900, height = 340, left = 42, right = 20, top = 24, bottom = 104;
        const plotWidth = width - left - right, plotHeight = height - top - bottom;
        const values = regions.map((entry) => Number(entry.value));
        const min = Math.min(0, ...values), max = Math.max(0, ...values);
        const range = max - min || 1;
        const y = (value) => top + ((max - value) / range) * plotHeight;
        const zero = y(0), slot = plotWidth / regions.length;
        const barWidth = Math.min(48, slot * 0.68);

        for (let tick = 0; tick <= 4; tick += 1) {
            const position = top + (plotHeight * tick) / 4;
            svg.append(
                publicSvgElement("line", {
                    x1: left,
                    y1: position,
                    x2: width - right,
                    y2: position,
                    class: "public-chart-grid",
                }),
            );
        }

        regions.forEach((entry, index) => {
            const value = Number(entry.value);
            const cx = left + slot * index + slot / 2;
            const valueY = y(value);
            const bar = publicSvgElement("rect", {
                x: cx - barWidth / 2,
                y: Math.min(valueY, zero),
                width: barWidth,
                height: Math.max(1, Math.abs(zero - valueY)),
                rx: 3,
                class: "public-chart-bar",
            });
            const title = publicSvgElement("title");
            title.textContent = `${entry.name}: ${formatPublicChartValue(value)}`;
            bar.append(title);
            svg.append(bar);
            const label = publicSvgElement("text", {
                x: cx + 8,
                y: height - bottom + 14,
                transform: `rotate(-42 ${cx + 8} ${height - bottom + 14})`,
                "text-anchor": "end",
            });
            label.textContent = entry.name
                .replace(/^Kabupaten\s+/i, "")
                .replace(/^Kota\s+/i, "");
            svg.append(label);
        });
    } else if (chartType === "donut") {
        const entries = regions.filter((entry) => Number(entry.value) >= 0);
        const total = entries.reduce((sum, entry) => sum + Number(entry.value), 0);
        if (total <= 0) {
            showEmpty();
            return;
        }

        const radius = 74, circumference = 2 * Math.PI * radius;
        let offset = 0;
        entries.forEach((entry, index) => {
            const value = Number(entry.value);
            if (value === 0) return;
            const length = (value / total) * circumference;
            const segment = publicSvgElement("circle", {
                cx: 450,
                cy: 130,
                r: radius,
                fill: "none",
                stroke: publicChartColors[index % publicChartColors.length],
                "stroke-width": 32,
                "stroke-dasharray": `${length} ${circumference - length}`,
                "stroke-dashoffset": -offset,
                transform: "rotate(-90 450 130)",
            });
            const title = publicSvgElement("title");
            title.textContent = `${entry.name}: ${formatPublicChartValue(value)}`;
            segment.append(title);
            svg.append(segment);
            offset += length;
        });
        const totalLabel = publicSvgElement("text", {
            x: 450,
            y: 135,
            "text-anchor": "middle",
            class: "public-chart-total",
        });
        totalLabel.textContent = formatPublicChartValue(total);
        svg.append(totalLabel);
        addLegend(entries, total);
    } else {
        showEmpty();
    }
});

const publicMaps = document.querySelectorAll("[data-public-map]");

if (publicMaps.length > 0) {
    const boundaryUrl = publicMaps[0].dataset.boundaries;
    const boundaryRequest = fetch(boundaryUrl).then((response) => {
        if (!response.ok) {
            throw new Error(`Gagal memuat batas wilayah (${response.status}).`);
        }

        return response.json();
    });
    const normalizeRegionName = (name) =>
        name
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .toLowerCase()
            .replace(/^(kabupaten|kab\.?|kota)\s*/, "")
            .replace(/[^a-z0-9]/g, "");

    publicMaps.forEach(async (container) => {
        const map = L.map(container, {
            scrollWheelZoom: false,
            zoomControl: true,
        });
        const details = container.closest("details");

        details?.addEventListener("toggle", () => {
            if (details.open) {
                window.requestAnimationFrame(() => map.invalidateSize());
            }
        });

        try {
            const [boundaries, values] = await Promise.all([
                boundaryRequest,
                Promise.resolve(JSON.parse(container.dataset.values || "[]")),
            ]);
            const valuesByRegion = new Map(
                values
                    .filter((entry) => Number.isFinite(Number(entry.value)))
                    .map((entry) => [normalizeRegionName(entry.name), Number(entry.value)]),
            );
            const maximum = Math.max(0, ...valuesByRegion.values());
            const colorFor = (value) => {
                if (value === undefined) return "#e2e8f0";
                const ratio = maximum > 0 ? value / maximum : 0;
                if (ratio >= 0.75) return "#1746a2";
                if (ratio >= 0.5) return "#2864e8";
                if (ratio >= 0.25) return "#6b96ed";
                return "#b9d0fa";
            };
            const layer = L.geoJSON(boundaries, {
                style: (feature) => ({
                    color: "#ffffff",
                    weight: 1.5,
                    fillColor: colorFor(
                        valuesByRegion.get(
                            normalizeRegionName(feature.properties.shapeName || ""),
                        ),
                    ),
                    fillOpacity: 0.85,
                }),
                onEachFeature: (feature, featureLayer) => {
                    const name = feature.properties.shapeName || "Wilayah";
                    const value = valuesByRegion.get(normalizeRegionName(name));
                    featureLayer.bindTooltip(
                        `${name}: ${value === undefined ? "belum tersedia" : formatPublicChartValue(value)}`,
                    );
                },
            }).addTo(map);

            map.fitBounds(layer.getBounds(), { padding: [8, 8] });
        } catch (error) {
            console.error(error);
            container.textContent = "Peta wilayah gagal dimuat.";
        }
    });
}

        const importForm = document.querySelector("[data-entry-wizard]");

        if (importForm) {
            const fileInput = document.getElementById("entry-template");
            const importedMapping = document.getElementById("entry-import-mapping");
            const staticMapping = document.getElementById("entry-static-mapping");
            const mappingPanels = document.querySelectorAll("[data-mapping-panel]");
            const hiddenFields = document.getElementById("entry-import-fields");
            const mappingConfirmation = document.getElementById(
                "entry-mapping-confirmed",
            );
            const importError = document.getElementById("entry-import-error");
            const currentYear = String(importForm.dataset.currentYear);
            const officialRegions = [...staticMapping.rows].map((row) => ({
                name: row.cells[0].textContent.trim(),
                code: row.cells[1].textContent.trim(),
            }));
            let importedRows = [];

            const normalize = (value) =>
                String(value ?? "")
                    .toLocaleLowerCase("id")
                    .normalize("NFD")
                    .replace(/[\u0300-\u036f]/g, "")
                    .replace(/^(kabupaten|kab\.|kota)\s*/i, "")
                    .replace(/[^a-z0-9]/g, "");

            const csvRows = (text) => {
                const firstLine = text.split(/\r?\n/, 1)[0] ?? "";
                const delimiter =
                    (firstLine.match(/;/g) ?? []).length >=
                    (firstLine.match(/,/g) ?? []).length
                        ? ";"
                        : ",";
                const rows = [];
                let row = [];
                let value = "";
                let quoted = false;

                for (let index = 0; index < text.length; index += 1) {
                    const character = text[index];
                    if (character === '"' && text[index + 1] === '"' && quoted) {
                        value += '"';
                        index += 1;
                    } else if (character === '"') {
                        quoted = !quoted;
                    } else if (character === delimiter && !quoted) {
                        row.push(value);
                        value = "";
                    } else if ((character === "\n" || character === "\r") && !quoted) {
                        if (character === "\r" && text[index + 1] === "\n") index += 1;
                        row.push(value);
                        rows.push(row);
                        row = [];
                        value = "";
                    } else {
                        value += character;
                    }
                }

                if (value !== "" || row.length > 0) {
                    row.push(value);
                    rows.push(row);
                }
                return rows;
            };

            const normalizeNumericValue = (value) => {
                if (value === null || value === undefined || value === "") return "";
                if (typeof value === "number") return String(value);
                const stringValue = String(value).trim();
                const comma = stringValue.lastIndexOf(",");
                const period = stringValue.lastIndexOf(".");

                if (comma >= 0 && period >= 0) {
                    return comma > period
                        ? stringValue.replace(/\./g, "").replace(",", ".")
                        : stringValue.replace(/,/g, "");
                }

                return comma >= 0 ? stringValue.replace(",", ".") : stringValue;
            };

            const parseWorkbook = async (file) => {
                const extension = file.name.split(".").pop()?.toLocaleLowerCase();
                const sheet =
                    extension === "csv"
                        ? csvRows((await file.text()).replace(/^\uFEFF/, ""))
                        : await readSheet(file);

                if (!sheet.length) throw new Error("File Excel tidak berisi baris data.");

                const headers = sheet[0].map((header) =>
                    String(header ?? "").trim().toLocaleLowerCase("id"),
                );
                const normalizedHeaders = headers.map(normalize);
                const regionIndex = normalizedHeaders.findIndex((header) =>
                    ["wilayah", "kabupatenkota", "kabupaten", "kota", "region"].includes(
                        header,
                    ),
                );
                const codeIndex = normalizedHeaders.findIndex((header) =>
                    ["kodekemendagri", "koderegion", "kodewilayah", "kode"].includes(
                        header,
                    ),
                );
                const yearIndex = normalizedHeaders.findIndex(
                    (header) => header === currentYear,
                );
                const valueIndex =
                    yearIndex >= 0
                        ? yearIndex
                        : normalizedHeaders.findIndex((header) =>
                              ["nilai", "value", "angka"].includes(header),
                          );

                if (regionIndex < 0 && codeIndex < 0) {
                    throw new Error(
                        "Kolom wilayah atau Kode Kemendagri tidak ditemukan di baris pertama.",
                    );
                }
                if (valueIndex < 0) {
                    throw new Error(
                        `Kolom nilai ${currentYear} tidak ditemukan. Gunakan template yang disediakan.`,
                    );
                }

                const parsedRows = sheet
                    .slice(1)
                    .map((cells) => ({
                        region: String(cells[regionIndex] ?? "").trim(),
                        code:
                            codeIndex < 0
                                ? ""
                                : String(cells[codeIndex] ?? "").trim(),
                        value: normalizeNumericValue(cells[valueIndex]),
                    }))
                    .filter((row) => row.region !== "" || row.code !== "");

                if (parsedRows.length === 0) {
                    throw new Error("Tidak ada baris wilayah yang bisa dipetakan.");
                }

                return parsedRows;
            };

            const findExactRegion = (row) => {
                const sourceCode = row.code.replace(/\s/g, "");
                if (sourceCode) {
                    const codeMatch = officialRegions.find(
                        (region) => region.code === sourceCode,
                    );
                    if (codeMatch) {
                        const nameScore = regionNameScore(row.region, codeMatch.name);
                        return !normalize(row.region) || nameScore >= 0.55
                            ? codeMatch.name
                            : "";
                    }
                    if (normalize(row.region)) {
                        return "";
                    }
                }

                const sourceName = normalize(row.region);
                const matches = officialRegions.filter(
                    (region) => normalize(region.name) === sourceName,
                );
                return matches.length === 1 ? matches[0].name : "";
            };

            const regionNameScore = (source, target) => {
                const sourceName = normalize(source);
                const targetName = normalize(target);
                if (!sourceName || !targetName) return 0;

                const distance = levenshteinDistance(sourceName, targetName);
                return 1 - distance / Math.max(sourceName.length, targetName.length);
            };

            const levenshteinDistance = (source, target) => {
                const previous = Array.from(
                    { length: target.length + 1 },
                    (_, index) => index,
                );
                for (let sourceIndex = 1; sourceIndex <= source.length; sourceIndex += 1) {
                    let diagonal = previous[0];
                    previous[0] = sourceIndex;
                    for (
                        let targetIndex = 1;
                        targetIndex <= target.length;
                        targetIndex += 1
                    ) {
                        const above = previous[targetIndex];
                        previous[targetIndex] = Math.min(
                            previous[targetIndex] + 1,
                            previous[targetIndex - 1] + 1,
                            diagonal +
                                (source[sourceIndex - 1] === target[targetIndex - 1]
                                    ? 0
                                    : 1),
                        );
                        diagonal = above;
                    }
                }

                return previous[target.length];
            };

            const regionCandidates = (row) => {
                const sourceName = normalize(row.region);
                if (!sourceName) return [];

                return officialRegions
                    .map((region) => ({
                        ...region,
                        score: regionNameScore(row.region, region.name),
                    }))
                    .filter((region) => region.score >= 0.55)
                    .sort((first, second) => second.score - first.score);
            };

            const updateMapping = () => {
                const selects = [...importedMapping.querySelectorAll("select")];
                const rows = [...importedMapping.querySelectorAll("tr")];
                const counts = new Map();
                selects.forEach((select) => {
                    if (select.value) {
                        counts.set(select.value, (counts.get(select.value) ?? 0) + 1);
                    }
                });

                let allUnique = selects.length > 0;
                selects.forEach((select, index) => {
                    const status = importedMapping.querySelector(
                        `[data-mapping-status="${index}"]`,
                    );
                    const mappingRow = rows[index];
                    const count = select.value ? counts.get(select.value) : 0;
                    status.className = "entry-mapping-status";
                    if (!select.value) {
                        allUnique = false;
                        if (mappingRow.dataset.confidence === "invalid") {
                            status.classList.add("is-required");
                            status.textContent = "Salah total: perbaiki file";
                        } else {
                            status.classList.add("is-review");
                            status.textContent = "Mirip / ambigu: pilih manual";
                        }
                    } else if (count > 1) {
                        allUnique = false;
                        status.classList.add("is-required");
                        status.textContent = "Duplikat, periksa";
                    } else {
                        status.classList.add("is-match");
                        status.textContent = select.dataset.automatic
                            ? "● Cocok otomatis"
                            : "● Dipilih OPD";
                    }
                });

                const complete =
                    allUnique &&
                    officialRegions.every((region) => counts.get(region.name) === 1);
                mappingConfirmation.disabled = !complete;
                if (!complete) mappingConfirmation.checked = false;
                hiddenFields.replaceChildren();

                importedRows.forEach((row, index) => {
                    [
                        ["region", row.region],
                        ["code", row.code],
                        ["value", row.value],
                    ].forEach(([field, value]) => {
                        const input = document.createElement("input");
                        input.type = "hidden";
                        input.name = `import_rows[${index}][${field}]`;
                        input.value = value;
                        hiddenFields.append(input);
                    });
                });

                selects.forEach((select, index) => {
                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = `region_mapping[${index}]`;
                    input.value = select.value;
                    hiddenFields.append(input);

                    if (select.value) {
                        const valueInput = [...document.querySelectorAll('input[name^="values["]')].find(
                            (element) =>
                                element.getAttribute("aria-label")?.endsWith(
                                    select.value,
                                ),
                        );
                        if (valueInput && valueInput.value !== importedRows[index].value) {
                            valueInput.value = importedRows[index].value;
                            valueInput.dispatchEvent(new Event("input", { bubbles: true }));
                        }
                    }
                });
            };

            const renderMapping = () => {
                importedMapping.replaceChildren();
                importedRows.forEach((row, index) => {
                    let exact = findExactRegion(row);
                    const candidates = exact ? [] : regionCandidates(row);
                    const bestCandidate = candidates[0];
                    const nextCandidate = candidates[1];
                    const sourceCode = row.code.replace(/\s/g, "");
                    const codeRegion = officialRegions.find(
                        (region) => region.code === sourceCode,
                    );
                    const codeConflictsWithName =
                        sourceCode &&
                        (!codeRegion ||
                            (normalize(row.region) &&
                                regionNameScore(row.region, codeRegion.name) < 0.55));
                    let confidence = exact ? "exact" : "invalid";
                    if (!exact && !codeConflictsWithName && bestCandidate) {
                        if (
                            bestCandidate.score >= 0.9 &&
                            (!nextCandidate ||
                                bestCandidate.score - nextCandidate.score >= 0.08)
                        ) {
                            exact = bestCandidate.name;
                            confidence = "automatic";
                        } else {
                            confidence = "review";
                        }
                    }
                    const tr = document.createElement("tr");
                    tr.dataset.confidence = confidence;
                    const source = document.createElement("td");
                    source.textContent = row.region || "Nama wilayah kosong";
                    if (row.code) source.textContent += ` · ${row.code}`;

                    const target = document.createElement("td");
                    const select = document.createElement("select");
                    select.setAttribute("aria-label", `Pemetaan wilayah ${row.region}`);
                    select.append(
                        new Option(
                            confidence === "invalid"
                                ? "Perbaiki nama/kode pada file"
                                : "Pilih wilayah tujuan",
                            "",
                        ),
                    );
                    const candidateOptions = confidence === "review"
                        ? candidates
                        : officialRegions;
                    candidateOptions.forEach((region) => {
                        select.append(
                            new Option(`${region.name} (${region.code})`, region.name),
                        );
                    });
                    select.disabled = confidence === "invalid";
                    select.value = exact;
                    select.dataset.automatic =
                        confidence === "exact" || confidence === "automatic"
                            ? "1"
                            : "";
                    select.addEventListener("change", () => {
                        select.dataset.automatic = "";
                        updateMapping();
                    });
                    target.append(select);

                    const state = document.createElement("td");
                    const badge = document.createElement("span");
                    badge.dataset.mappingStatus = String(index);
                    state.append(badge);
                    tr.append(source, target, state);
                    importedMapping.append(tr);
                });
                updateMapping();
            };

            fileInput?.addEventListener("change", async () => {
                importError.hidden = true;
                importError.textContent = "";
                fileInput.dataset.importReady = "false";
                importedRows = [];
                importedMapping.replaceChildren();
                hiddenFields.replaceChildren();
                mappingConfirmation.checked = false;
                mappingConfirmation.disabled = true;

                const file = fileInput.files?.[0];
                if (!file) return;
                try {
                    importedRows = await parseWorkbook(file);
                    renderMapping();
                    fileInput.dataset.importReady = "true";
                    mappingPanels.forEach((panel) => {
                        panel.hidden = panel.dataset.mappingPanel === "grid";
                    });
                } catch (error) {
                    fileInput.dataset.importReady = "false";
                    importError.textContent =
                        error instanceof Error
                            ? error.message
                            : "File Excel tidak dapat dibaca.";
                    importError.hidden = false;
                    mappingPanels.forEach((panel) => {
                        panel.hidden = panel.dataset.mappingPanel === "grid";
                    });
                    fileInput.value = "";
                }
            });

            document.querySelectorAll('input[name="input_mode"]').forEach((input) => {
                input.addEventListener("change", () => {
                    if (input.value === "grid" && input.checked) {
                        mappingPanels.forEach((panel) => {
                            panel.hidden = panel.dataset.mappingPanel === "template";
                        });
                        mappingConfirmation.disabled = false;
                        mappingConfirmation.checked = false;
                    } else if (input.value === "template" && input.checked) {
                        mappingPanels.forEach((panel) => {
                            panel.hidden = panel.dataset.mappingPanel === "grid";
                        });
                        updateMapping();
                    }
                });
            });

            importForm.addEventListener("submit", (event) => {
                const mode = document.querySelector(
                    'input[name="input_mode"]:checked',
                )?.value;
                if (mode === "template" && importedRows.length === 0) {
                    event.preventDefault();
                    importError.textContent =
                        "Pilih file Excel yang valid sebelum melanjutkan.";
                    importError.hidden = false;
                }
            });
        }

const recommendationUpload = document.querySelector("[data-recommendation-upload]");

if (recommendationUpload) {
    const recommendationTable = document.querySelector("[data-recommendation-rows]");
    const recommendationError = document.querySelector("[data-recommendation-import-error]");
    const columns = JSON.parse(recommendationTable.dataset.columns || "[]");
    const regions = JSON.parse(recommendationTable.dataset.regions || "[]");
    const regionColumnIndex = recommendationTable.dataset.regionColumnIndex === ""
        ? null
        : Number(recommendationTable.dataset.regionColumnIndex);
    const usesAllRegions = recommendationTable.dataset.allRegions === "true";

    const normalizeHeader = (value) => String(value ?? "")
        .toLocaleLowerCase("id")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[^a-z0-9]/g, "");

    const parseCsv = (text) => {
        const firstLine = text.split(/\r?\n/, 1)[0] ?? "";
        const delimiter = (firstLine.match(/;/g) ?? []).length >
            (firstLine.match(/,/g) ?? []).length ? ";" : ",";
        const rows = [];
        let row = [];
        let value = "";
        let quoted = false;

        for (let index = 0; index < text.length; index += 1) {
            const character = text[index];
            if (character === '"' && text[index + 1] === '"' && quoted) {
                value += '"';
                index += 1;
            } else if (character === '"') {
                quoted = !quoted;
            } else if (character === delimiter && !quoted) {
                row.push(value);
                value = "";
            } else if ((character === "\n" || character === "\r") && !quoted) {
                if (character === "\r" && text[index + 1] === "\n") index += 1;
                row.push(value);
                rows.push(row);
                row = [];
                value = "";
            } else {
                value += character;
            }
        }
        if (value !== "" || row.length > 0) {
            row.push(value);
            rows.push(row);
        }

        return rows;
    };

    recommendationUpload.addEventListener("change", async () => {
        recommendationError.hidden = true;
        recommendationError.textContent = "";
        const file = recommendationUpload.files?.[0];
        if (!file) return;

        try {
            const sheet = file.name.toLocaleLowerCase().endsWith(".csv")
                ? parseCsv((await file.text()).replace(/^\uFEFF/, ""))
                : await readSheet(file);
            if (sheet.length < 2) {
                throw new Error("File Excel tidak memiliki baris data.");
            }

            const headers = sheet[0].map(normalizeHeader);
            const columnIndexes = columns.map((column) => headers.indexOf(normalizeHeader(column)));
            if (columnIndexes.some((index) => index < 0)) {
                throw new Error("Nama kolom pada file tidak sesuai dengan susunan tabel rekomendasi.");
            }

            let rows = sheet.slice(1)
                .filter((cells) => cells.some((cell) => String(cell ?? "").trim() !== ""))
                .map((cells) => columnIndexes.map((index) => String(cells[index] ?? "").trim()));

            if (usesAllRegions) {
                const normalizeRegion = (value) => normalizeHeader(value)
                    .replace(/^(kabupaten|kab|kota)/, "");
                const rowsByRegion = new Map(
                    rows.map((row) => [normalizeRegion(row[regionColumnIndex]), row]),
                );

                if (rows.length !== regions.length || rowsByRegion.size !== regions.length) {
                    throw new Error("File Excel harus memuat setiap wilayah Sulawesi Tengah tepat satu kali.");
                }

                rows = regions.map((region) => {
                    const row = rowsByRegion.get(normalizeRegion(region));
                    if (!row) {
                        throw new Error(`Baris ${region} tidak ditemukan pada file Excel.`);
                    }
                    row[regionColumnIndex] = region;
                    return row;
                });
            }

            if (rows.length === 0 || rows.length > 100) {
                throw new Error("Jumlah baris data harus antara 1 sampai 100.");
            }

            recommendationUpload.dispatchEvent(new CustomEvent("recommendation-table-import", {
                detail: { rows },
            }));
        } catch (error) {
            recommendationError.textContent = error instanceof Error
                ? error.message
                : "File Excel tidak dapat dibaca.";
            recommendationError.hidden = false;
            recommendationUpload.value = "";
        }
    });
}
