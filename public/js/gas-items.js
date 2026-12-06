(function () {
    'use strict';

    console.log('[Gas JS] Script loaded v45-catalogue');

    // ======================
    // CONFIGURATION
    // ======================
    var GAS_OPTIONS = [
        { value: 'Nitrogen', label: 'Nitrogen - نيتروجين' },
        { value: 'Liquid Nitrogen', label: 'نيتروجين سائل - Liquid Nitrogen' },
        { value: 'Helium', label: 'Helium - هيليوم' },
        { value: 'Argon', label: 'أرجون - Argon' },
        { value: 'Oxygen', label: 'أكسجين - Oxygen' },
        { value: 'CO2', label: 'ثاني أكسيد الكربون - CO2' },
        { value: 'Acetylene', label: 'أسيتيلين - Acetylene' },
        { value: 'Hydrogen', label: 'هيدروجين - Hydrogen (H₂)' },
        { value: 'Zero Air', label: 'هواء صفري - Zero Air' },
        { value: 'Mixed Gas', label: 'غاز مخلوط - Mixed Gas' },
        { value: 'Other', label: 'أخرى - Other' }
    ];

    // Predefined items for the "Other / أخرى" supply type (a custom name is also allowed).
    var OTHER_ITEMS = [
        { value: 'أكياس نفايات - صغير', label: 'أكياس نفايات - صغير / Waste Bags - Small' },
        { value: 'أكياس نفايات - كبير', label: 'أكياس نفايات - كبير / Waste Bags - Large' },
        { value: 'ملفات', label: 'ملفات / Files' },
        { value: 'حاوية حفظ ملفات بلاستيكية حجم ٢٥٠ لتر', label: 'حاوية حفظ ملفات بلاستيكية حجم ٢٥٠ لتر / Plastic File Box 250L' },
        { value: 'أظرف صغيرة بيضاء لحفظ كروت عينات دم (١٠٠ ظرف)', label: 'أظرف صغيرة بيضاء لحفظ كروت عينات دم (١٠٠ ظرف) / White Envelopes for Blood-Sample Cards' }
    ];

    var PRINTER_CARTRIDGES = {
        'Hp Printer M553': { ink: '(508A SET)', is_set: true },
        'Hp Printer M551': { ink: '(507A SET)', is_set: true },
        'Hp Printer M281': { ink: '(203A SET)', is_set: true },
        'Hp Printer M282': { ink: '(207A SET)', is_set: true },
        'Hp Printer M283': { ink: '(207A SET)', is_set: true },
        'Hp Printer Cp3525': { ink: '(504A SET)', is_set: true },
        'Hp Printer M277': { ink: '(201A SET)', is_set: true },
        'Hp Printer M402n': { ink: '(26A)', is_set: false },
        'Hp Printer Pro 400 MFP': { ink: '(80A)', is_set: false },
        'Hp Printer P2055': { ink: '(05A)', is_set: false },
        'Canon Printer MF4350d': { ink: '(FX10)', is_set: false },
        'Hp Printer M426fdw': { ink: '(26A)', is_set: false },
        'Hp Printer OfficeJet 7612 (A3)': { ink: '(932,933 SET)', is_set: true },
        'Hp Printer Cp1525N': { ink: '(128A SET)', is_set: true },
        'Hp Printer Cp2025': { ink: '(304A SET)', is_set: true },
        'Hp Printer M254mn': { ink: '(202A SET)', is_set: true },
        'Hp Printer OfficeJet 7740 (A3)': { ink: '(952 SET)', is_set: true },
        'Hp Printer Pro Mfp M477fw': { ink: '(410 SET)', is_set: true },
        'Lexmark MS312dn': { ink: '(501H)', is_set: false },
        'Hp Printer 1536fdn': { ink: '(78A)', is_set: false },
        'Hp Printer Cp1025': { ink: '(126A SET)', is_set: true },
        'Hp Printer P2015': { ink: '(53A)', is_set: false },
        'Hp Printer Pro 300 COLOR': { ink: '(305 SET)', is_set: true },
        'Hp Printer Pro 200 M251n': { ink: '(131A SET)', is_set: true },
        'Hp Printer Pro 400 M401a': { ink: '(80A SET)', is_set: true },
        'Hp Printer P1005': { ink: '(35A)', is_set: false },
        'Hp Printer P3015': { ink: '(55A)', is_set: false },
        'Zebra Barcode Printer': { ink: 'INK Ribbon', is_set: false },
        'HP Printer CM1415fn': { ink: '(128A SET)', is_set: true },
        'HP LJ OKI B412': { ink: 'B412 Toner', is_set: false },
        'HP LJ M3303': { ink: '222A Toner', is_set: false },
        'HP LJ 150A': { ink: '117A Toner', is_set: false },
        'HP LJ M5700': { ink: '213A Toner', is_set: false },
        'HP LJ 1536dnf': { ink: '78A Toner', is_set: false },
        'CANON M4350d': { ink: 'FX10 Toner', is_set: false },
        'HP LJ MFP 3303': { ink: '222A Toner', is_set: false },
        'HP LJ CM1415fn': { ink: '128A Toner', is_set: false },
        'HP LJ PRO 300 M351A': { ink: '305A Toner', is_set: false },
        'HP LJ 4303': { ink: '230A Toner', is_set: false },
        'Kyocera': { ink: 'K3303NR', is_set: false },
        'HP OFFICE J9010e': { ink: '963Xl,963 INK', is_set: false },
        'HP LJ CP1525': { ink: 'CE320A Toner', is_set: false },
        'HP LJ Pro 200': { ink: '131A Toner', is_set: false },
        'HP LJ M507': { ink: '89A Toner', is_set: false },
        'HP LJ PRO 4003n': { ink: '151A Toner', is_set: false },
        'HP LJ M254dw': { ink: '203A Toner', is_set: false },
        'HP LJ Pro 177Fw': { ink: '131A Toner', is_set: false },
        'HP LJ PRO M447fw': { ink: '410A Toner', is_set: false },
        'HP Color LaserJet CP1515n': { ink: '(CB540,541,542,543)', is_set: false },
        'HP LaserJet Pro MFP M130fw': { ink: '(17A)', is_set: false },
        'Xerox Workcenter 3025': { ink: '-3025', is_set: false },
        'Canon Sensys 7750cdn': { ink: '(Canon723h Set)', is_set: true },
        'HP M555': { ink: '(212A SET)', is_set: true },
        'HP M254nw': { ink: '(203A SET)', is_set: true },
        'HP LaserJet MFP436nda': { ink: '(56A)', is_set: false },
        'HP Pro 200': { ink: '(131A SET)', is_set: true },
        'HP 1320': { ink: '(49A)', is_set: false },
        'HP M254dw': { ink: '(203A SET)', is_set: true },
        'OKI B432': { ink: 'Toner(OKI)', is_set: false },
        'HP Color Cp1525n': { ink: 'Toner(128A SET)', is_set: true },
        'HP Enterprise M506': { ink: '87A', is_set: false },
        'Oki B412': { ink: 'B472', is_set: false },
        'HP LaserJet M102A': { ink: 'CE 320', is_set: false },
        'HP LaserJet P1005': { ink: '35A', is_set: false },
        'HP LaserJet P1006': { ink: '35A', is_set: false },
        'HP LaserJet P2035': { ink: '05A', is_set: false },
        'HP LaserJet 1320': { ink: '49A', is_set: false },
        'HP LaserJet M506': { ink: '87A', is_set: false },
        'HP LaserJet P1102w': { ink: '85A', is_set: false },
        'HP LaserJet MFP 400 M425': { ink: '203A', is_set: false },
        'HP LaserJet M283fdw': { ink: '207A', is_set: false },
        'HP LaserJet M252': { ink: '201A', is_set: false },
        'HP LaserJet P4015': { ink: '64A', is_set: false },
        'HP LaserJet Tank 1602w': { ink: '15A', is_set: false },
        'HP LaserJet M254': { ink: '203A', is_set: false },
        'HP LaserJet M102A (17A)': { ink: '17A', is_set: false },
        'LEXMARK MS312dn': { ink: 'MS310/MS312', is_set: false },
        'HP Laserjet Pro 300clr M351a': { ink: '305A', is_set: false },
        'HP clr Laserjet Pro MFP176n': { ink: 'CF325A', is_set: false },
        'HP Laserjet Pro 400clr M451nw': { ink: '305A', is_set: false },
        'HP clr Laserjet Pro MFP M283fdw': { ink: '207A', is_set: false },
        'HP Laserjet P3015': { ink: '55A Black', is_set: false },
        'HP Laserjet Pro 200clr M251ln': { ink: 'CB540A', is_set: false },
        'HP clr Laserjet Enterprise M553': { ink: '508A', is_set: false },
        'HP Laserjet Pro 400clr M451nw (410A)': { ink: '410A', is_set: false },
        'HP Laserjet 200clr M251n': { ink: '131A', is_set: false },
        'HP Laserjet P2055d': { ink: 'CE505A/Canon719 Black', is_set: false },
        'HP Laserjet P1102': { ink: '85A Black', is_set: false },
        'LASER JET CP1025 COLOR': { ink: '(126A)', is_set: false },
        'CANON I-SENSYS MF628CW': { ink: '(731 SET)', is_set: true },
        'KYOCERA FS-6525 MFP': { ink: 'TK-475', is_set: false },
        'HP LASERJET 1300': { ink: '13A', is_set: false },
        'CANNON LBP613cdw': { ink: '45A', is_set: false },
        'OKI B412': { ink: 'B412', is_set: false },
        'Panasonic KX-FP 701': { ink: 'KX-FA57E', is_set: false },
        'HP LaserJet 1018': { ink: 'HP 12A', is_set: false },
        'HP LaserJet 2300d': { ink: '10A', is_set: false },
        'CANON i-SENSYS MF8330Cdn': { ink: '(718 Set)', is_set: true },
        'HP CP1215': { ink: '(125A Set)', is_set: true },
        'HP M252n': { ink: '(201A)', is_set: false },
        'HP 2200d': { ink: '(96A)', is_set: false },
        'CANON LBP3300': { ink: '(708H)', is_set: false },
        'CANON sensys LBP5050': { ink: '(716 Set)', is_set: true }
    };

    var ALL_PRINTERS = Object.keys(PRINTER_CARTRIDGES).sort();

    // The lists above are only the FALLBACK. When the server publishes a
    // catalogue (#inventory_catalog — printers table + warehouse items, see
    // App\Support\Inventory::catalog()), it replaces them, so a printer or an
    // item the admin adds in Nova is requestable without touching this file.
    var catalogRaw = null;
    function applyCatalog() {
        var el = document.getElementById('inventory_catalog');
        if (!el || !el.value || el.value === catalogRaw) return;
        catalogRaw = el.value;

        var c;
        try { c = JSON.parse(el.value); } catch (e) { return; }
        if (!c || Array.isArray(c)) return;

        if (c.printers && Object.keys(c.printers).length) {
            PRINTER_CARTRIDGES = c.printers;
            ALL_PRINTERS = Object.keys(PRINTER_CARTRIDGES).sort();
        }
        if (c.gases && c.gases.length) {
            GAS_OPTIONS = c.gases.slice();
            var hasOther = GAS_OPTIONS.some(function (g) { return g.value === 'Other'; });
            if (!hasOther) GAS_OPTIONS.push({ value: 'Other', label: 'أخرى - Other' });
        }
        if (c.other && c.other.length) {
            OTHER_ITEMS = c.other;
        }
        if (c.consumables && !Array.isArray(c.consumables) && Object.keys(c.consumables).length) {
            CONSUMABLE_INSTRUMENTS = c.consumables;
        }
        console.log('[Gas JS] Catalogue loaded from the database:', ALL_PRINTERS.length, 'printers,', GAS_OPTIONS.length, 'gases');
    }

    // The 4 cartridge colors (always available for every printer)
    var INK_COLORS = [
        { value: 'black', ar: 'أسود', en: 'Black', hex: '#111827' },
        { value: 'cyan', ar: 'سماوي', en: 'Cyan', hex: '#06b6d4' },
        { value: 'magenta', ar: 'أرجواني', en: 'Magenta', hex: '#db2777' },
        { value: 'yellow', ar: 'أصفر', en: 'Yellow', hex: '#eab308' }
    ];
    function inkColorMeta(value) {
        for (var i = 0; i < INK_COLORS.length; i++) {
            if (INK_COLORS[i].value === value) return INK_COLORS[i];
        }
        return { value: value, ar: value, en: value, hex: '#71717a' };
    }

    // Whitelisted MOI codes for gas equipment
    var GAS_EQUIPMENT_CODES = [
        'ABH-CT-13', 'ABH-CT-17', 'ABH-CT-21',
        'BAH-CT-01', 'BAH-CT-17',
        'AJF-CT-03', 'AJF-CT-05',
        'AR-CT-28',
        'DAM-CT-01', 'DAM-CT-02', 'DAM-CT-18', 'DAM-CT-19', 'DAM-CT-05',
        'DMM-CT-39', 'DMM-CT-40',
        'TBK-CT-04', 'TBK-CT-07', 'TBK-CT-18', 'TBK-CT-19',
        'JED-CT-01', 'JED-CT-02', 'JED-CT-04', 'JED-CT-07', 'JED-CT-34', 'JED-CT-35', 'JED-CT-38',
        'HAIL-CT-02',
        'NAJ-CT-03', 'NAJ-CT-06',
        'MAK-CT-01', 'MAK-CT-21', 'MAK-CT-22', 'MAK-CT-23', 'MAK-CT-43', 'MAK-CT-44',
        'DRA-CT-01', 'DRA-CT-05', 'DRA-CT-07', 'DRA-CT-08', 'DRA-CT-09', 'DRA-CT-16', 'DRA-CT-29', 'DRA-CT-30',
        'MED-CT-01', 'MED-CT-06', 'MED-CT-09', 'MED-CT-19', 'MED-CT-20', 'MED-CT-27', 'MED-CT-37', 'MED-CT-38',
        'JIZ-CT-15', 'JIZ-CT-17', 'JIZ-CT-31',
        'TIF-CT-02', 'TIF-CT-24',
        'QSM-CT-03', 'QSM-CT-04', 'QSM-CT-13', 'QSM-CT-16',
        'RUH-CT-15', 'RUH-CT-24', 'RUH-CT-27', 'RUH-CT-29', 'RUH-CT-47', 'RUH-CT-79', 'RUH-CT-90', 'RUH-CT-93', 'RUH-CT-94', 'RUH-CT-95', 'RUH-CT-96', 'RUH-CT-97'
    ];

    // Equipment data (loaded dynamically from PHP via data-equipment attribute)
    var ALL_EQUIPMENT = [];

    // ======================
    // STATE
    // ======================
    var gasEquipmentItems = []; // { id, equipmentId, equipmentLabel, gases: [{gas_type, quantity}] }
    var inkPrinters = []; // { id, printer, ink, is_set, colors: [{color, qty}], photo }
    var inkPrinterFiles = {}; // map printerId -> File (newly picked, pending upload)
    var nextGasId = 1;
    var nextPrinterId = 1;

    // Consumable state
    var CONSUMABLE_INSTRUMENTS = {
        '3500 Genetic Analyzer': ['FITMENT,W/CHECK VALVE', 'CAPILLARY ARRAY 24-CAP 36CM RUO', 'CAPILLARY ARRAY 8-CAP 36CM RUO EACH', 'AIR FILTER 3500', 'SWAB,FOAM SMALL 6 HANDLE 10 PC EACH', 'DS-33 (DYE SET G5) MATRIX STD KIT [VAT Exempted]', 'DS-36 MATRIX STANDARD KIT (DYE SET J6) [VAT Exempted]', 'DS-33 LIZ600 GENESCAN INSTALL KIT [VAT Exempted]'],
        '7500 RTPCR': ['LMP,HALOGEN NEW REFLECTOR RC EACH', 'LATCH,PUSH TO CLOSE 3MM THK EACH', '96 WELL RNASE P VERIF PLATE NO PAD [VAT Exempted]', 'FG,7500 SPECTRAL DYE CAL KIT EACH [VAT Exempted]', '7500 SPECTRAL RED DYE CAL KIT EACH [VAT Exempted]', '96WSTD CALIBRATION PLATE W/JUN JUN DYE [VAT Exempted]', '96 WELL CAL PLATE W/ MP DYE MP DYE [VAT Exempted]', '96WSTD CALIBRATION PLATE W/ABY ABY DYE [VAT Exempted]', 'TAQMAN RNASE P 96-WELL INSTR VERIF PLATE [VAT Exempted]', '96-WELL ROI&BACKGROUND PLATES EACH [VAT Exempted]', 'STD 96-WELL 10-DYE CAL KIT EA [VAT Exempted]'],
        'Hamilton': ['CONSUMABLE KIT 8 EASYPUNCH', 'Consumable Kit 1 - single channel 1000 \u00b5L', 'SET OF 8 STOP DISK PX', 'SET OF 8 CORE O-RING', 'Hamilton Verification Solution', 'TOPAS GREASE', 'SILICON FLUID', 'ERGO 4003'],
        'Microscope': ['UV Lamps'],
        'Scanning Electron Microscope': ['K- Type Filaments', 'Cleaning Polish', 'Vacuum Grese', 'LV Apperture', 'Oval Apperture', 'DP Pump Oil', 'Carbon tabs', 'Carbon tapes', 'Chiller cooling gas'],
        'SEM FEI QUANTA 250': ['Filament'],
        'GC-MS Gas Chromatography': ['2 ml vials with caps', 'Filaments', 'Ferrule', 'Glass liners', 'Gas Filters', 'Column HP 5MS', 'Syringes', 'OFN Standard'],
        'LC/MS MS HPLC with Dual MS': ['PPG Standard', 'Column'],
        'Ion Chromatography': ['Column', 'Filters', 'Calibration standard ISO'],
        'GC-Head Space with Top Vacuum Injector': ['10/20 ml vials with caps', 'Ferrule', 'Glass liners', 'Column HP ALC1'],
        'GRIM3': ['Lenses'],
        'FTIR Infrared Spectrometer': ['Polysterene standard'],
        'IonScan device': ['Filters', 'Condenser tube filters', 'Filters tubes', 'sample swabs'],
        'SABRE 5000': ['filters'],
        'SMITHS GAS ID SYS': ['sample bags'],
        'X-RAY SPECTOMETER EDX-720': ['sample holders'],
        'Refrigerator': ['Compressor gas'],
        'Freezer': ['Compressor gas'],
        'HP-LC HPLC': ['Columns', 'Filters'],
        'UV machine Spectroscopy': ['Lamps'],
        'fume hood': ['lamps'],
        'GC Head Space Scion': ['10/20 ml vials with caps', 'Ferrule', 'Glass liners', 'Column RTX-1'],
        'Milli-Q Water Purifier Direct-8': ['Q Pack Filters', 'Progard Filete', 'Tank lavel sensor', 'Vent valve filter'],
        'Elga DV-25 Water Purifier': ['LC-100 Filter', 'UV Lamps', 'Tap Filter'],
        'KARDEX file storage': ['Hanging files', 'Plastic Storage Boxes'],
        'Refrigerator and Freezer Cabinet': ['Compressor gas'],
        'GC-MS Shimadzu': ['Ferrules', 'Column', 'Filaments', 'Syringes', 'Septa'],
        'IC 6000': ['Columns', 'filters', 'tubings'],
        'IONSCAN 600': ['Swabs', 'filters', 'filter tubes'],
        'Microwave Digestion Systems': ['Dye sets'],
        'GC-TEA': ['Coulumn', 'Ferrule', 'glass liners', 'septa'],
        'GC-FID': ['Coulumn', 'Ferrule', 'glass liners', 'septa'],
        'ICPMS': ['Nebulizers', 'Spray Chambers', 'Torches', 'Calibration standard ISO', 'tuning solution'],
        'QTOF X500R': ['Ammonium acetate, formic acid', 'Syringes', 'Consumables kit', 'Calibration standard ISO']
    };
    // Which Central-Lab section(s) each instrument belongs to. Keys MUST match
    // CONSUMABLE_INSTRUMENTS above — the map lives here so the two lists cannot
    // drift apart. Sections: chemistry | toxicology | dna_casework |
    // dna_database | ngs (App\Models\Equipment::LAB_SECTIONS).
    //
    // Derived from the lab's own inventory: an instrument is listed under a
    // section when that section actually owns one. Shared infrastructure
    // (fridges, freezers, fume hoods, water purifiers, KARDEX) sits in every
    // section, because every section has them.
    //
    // Anything absent from this map is shown to every section rather than
    // hidden — a missing entry must not silently make an instrument
    // unorderable.
    var ALL_SECTIONS = ['chemistry', 'toxicology', 'dna_casework', 'dna_database', 'ngs'];
    var INSTRUMENT_SECTIONS = {
        '3500 Genetic Analyzer': ['dna_casework', 'dna_database'],
        '7500 RTPCR': ['dna_casework', 'dna_database'],
        'Hamilton': ['dna_casework', 'dna_database', 'ngs'],
        'Microscope': ['chemistry', 'dna_casework'],
        'Scanning Electron Microscope': ['chemistry'],
        'SEM FEI QUANTA 250': ['chemistry'],
        'GC-MS Gas Chromatography': ['chemistry', 'toxicology'],
        'LC/MS MS HPLC with Dual MS': ['chemistry', 'toxicology'],
        'Ion Chromatography': ['chemistry'],
        'GC-Head Space with Top Vacuum Injector': ['chemistry', 'toxicology'],
        'GRIM3': ['chemistry'],
        'FTIR Infrared Spectrometer': ['chemistry', 'toxicology'],
        'IonScan device': ['chemistry', 'toxicology'],
        'SABRE 5000': ['chemistry'],
        'SMITHS GAS ID SYS': ['chemistry', 'toxicology'],
        'X-RAY SPECTOMETER EDX-720': ['chemistry'],
        'Refrigerator': ALL_SECTIONS,
        'Freezer': ALL_SECTIONS,
        'HP-LC HPLC': ['chemistry', 'toxicology'],
        'UV machine Spectroscopy': ['chemistry', 'dna_casework', 'dna_database'],
        'fume hood': ALL_SECTIONS,
        'GC Head Space Scion': ['chemistry', 'toxicology'],
        'Milli-Q Water Purifier Direct-8': ALL_SECTIONS,
        'Elga DV-25 Water Purifier': ALL_SECTIONS,
        'KARDEX file storage': ALL_SECTIONS,
        'Refrigerator and Freezer Cabinet': ALL_SECTIONS,
        'GC-MS Shimadzu': ['chemistry', 'toxicology'],
        'IC 6000': ['chemistry'],
        'IONSCAN 600': ['chemistry', 'toxicology'],
        'Microwave Digestion Systems': ['toxicology'],
        'GC-TEA': ['chemistry'],
        'GC-FID': ['toxicology'],
        'ICPMS': ['toxicology'],
        'QTOF X500R': ['chemistry']
    };

    // The requester's sections, published as JSON by
    // SupplyWorkorder::buildDynamicContainers(). Empty for admins and for
    // everyone outside the Central Lab — they get the full list. More than one
    // when an admin granted extra sections.
    function userLabSections() {
        var el = document.getElementById('lab_sections');
        if (!el || !el.value) return [];

        try {
            var parsed = JSON.parse(el.value);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function instrumentsForUser() {
        var sections = userLabSections();
        var all = Object.keys(CONSUMABLE_INSTRUMENTS).sort();

        if (!sections.length) return all;

        return all.filter(function (name) {
            var owners = INSTRUMENT_SECTIONS[name];
            if (!owners) return true; // unmapped -> visible, never silently lost

            return owners.some(function (owner) {
                return sections.indexOf(owner) !== -1;
            });
        });
    }

    var consumableInstrumentItems = []; // { id, instrument, consumables: [{name, quantity}] }
    var otherItems = []; // { id, name, quantity } — the "Other / أخرى" supply type
    var existingDataLoaded = false;
    var nextConsumableId = 1;
    var nextOtherId = 1;

    // ======================
    // HELPERS
    // ======================
    function getContainer(id) {
        return document.getElementById(id);
    }

    function getSupplyTypeValue() {
        var selectors = [
            'select[dusk="supply_type"]',
            '[dusk="supply_type"] select',
            '#supply_type'
        ];
        for (var i = 0; i < selectors.length; i++) {
            var el = document.querySelector(selectors[i]);
            if (el) return el.value;
        }
        var novaField = document.querySelector('[data-attribute="supply_type"]');
        if (novaField) {
            var sel = novaField.querySelector('select');
            if (sel) return sel.value;
        }
        return null;
    }

    // ----- Inventory (المخزون) -----
    // Warehouse balances published by SupplyWorkorder::buildDynamicContainers()
    // as { "category|item_key": qty }. null = inventory not installed → the
    // form shows no availability at all.
    var stockCache = null;
    function stockMap() {
        var el = document.getElementById('inventory_stock');
        if (!el || !el.value) return null;
        if (stockCache && stockCache.raw === el.value) return stockCache.map;
        try {
            var parsed = JSON.parse(el.value);
            stockCache = { raw: el.value, map: parsed };
            return parsed;
        } catch (e) {
            return null;
        }
    }

    function stockNorm(value) {
        return String(value == null ? '' : value).replace(/\s+/g, ' ').trim().toLowerCase();
    }

    // MUST stay in step with App\Support\Inventory::keyFor().
    function stockKey(category, group, variant, name) {
        if (category === 'ink') return 'ink|' + stockNorm(group).replace(/^[(]([^ ()|]+)[)]$/, '$1') + '|' + stockNorm(variant);
        if (category === 'consumable') return 'consumable|' + stockNorm(group) + '|' + stockNorm(name);
        return category + '|' + stockNorm(name);
    }

    // Quantity in the warehouse, or null when unknown (inventory not installed).
    // An item the warehouse has never held counts as 0.
    function stockQty(category, group, variant, name) {
        var map = stockMap();
        if (!map || Array.isArray(map)) return null;
        var qty = map[stockKey(category, group, variant, name)];
        return typeof qty === 'number' ? qty : 0;
    }

    // " (المتوفر: N)" for a <select> option label.
    function stockSuffix(category, group, variant, name) {
        var qty = stockQty(category, group, variant, name);
        if (qty === null) return '';
        return qty > 0 ? ' — المتوفر: ' + qty : ' — غير متوفر بالمخزن';
    }

    // Coloured pill for a chosen row.
    function stockBadge(category, group, variant, name) {
        var qty = stockQty(category, group, variant, name);
        if (qty === null) return '';
        var ok = qty > 0;
        return '<span title="رصيد المخزن / Warehouse stock" style="flex:0 0 auto;font-size:11px;font-weight:700;padding:3px 8px;border-radius:999px;white-space:nowrap;'
            + 'background:' + (ok ? 'rgba(16,185,129,.15)' : 'rgba(239,68,68,.15)') + ';color:' + (ok ? '#10b981' : '#ef4444') + ';">'
            + (ok ? 'المتوفر: ' + qty : 'غير متوفر بالمخزن') + '</span>';
    }

    // suffixFor(value) -> text appended to each option's label (optional).
    function buildSelectOptions(items, selectedValue, placeholder, suffixFor) {
        var html = '<option value="">' + (placeholder || '-- اختر --') + '</option>';
        for (var i = 0; i < items.length; i++) {
            var item = items[i];
            var value = typeof item === 'object' ? item.value : item;
            var label = typeof item === 'object' ? item.label : item;
            if (suffixFor) label += suffixFor(value);
            html += '<option value="' + value + '"' + (selectedValue === value ? ' selected' : '') + '>' + label + '</option>';
        }
        // A value saved earlier that is no longer in the list (item hidden or
        // renamed since) is kept selectable, so editing an old request does
        // not silently blank it.
        if (selectedValue) {
            var known = items.some(function (it) { return (typeof it === 'object' ? it.value : it) === selectedValue; });
            if (!known) html += '<option value="' + selectedValue + '" selected>' + selectedValue + '</option>';
        }
        return html;
    }

    // ======================
    // UPDATE HIDDEN FIELDS
    // ======================
    function updateGasHiddenField() {
        var field = getContainer('gas_items_json_field');
        if (!field) return;
        var data = gasEquipmentItems.map(function (item) {
            return {
                equipment_id: item.equipmentId,
                equipment_label: item.equipmentLabel,
                gases: item.gases.map(function (g) {
                    return {
                        gas_type: g.gas_type,
                        quantity: g.quantity
                    };
                })
            };
        });
        field.value = JSON.stringify(data);
        console.log('[Gas JS] Gas data updated:', data.length, 'equipment items');
    }

    function updateInkHiddenField() {
        var field = getContainer('ink_printers_json_field');
        if (!field) return;
        var data = inkPrinters.map(function (p) {
            return {
                printer: p.printer,
                ink: p.ink,
                is_set: p.is_set,
                colors: (p.colors || []).map(function (c) {
                    return { color: c.color, qty: parseInt(c.qty) || 0 };
                }),
                photo: p.photo || ''
            };
        });
        field.value = JSON.stringify(data);
        console.log('[Gas JS] Ink data updated:', data.length, 'printers');
    }

    function updateConsumableHiddenField() {
        var field = getContainer('consumable_items_json_field');
        if (!field) return;
        var data = consumableInstrumentItems.map(function (item) {
            return {
                instrument: item.instrument,
                consumables: item.consumables.map(function (c) {
                    return { name: c.name, quantity: c.quantity };
                })
            };
        });
        field.value = JSON.stringify(data);
        console.log('[Gas JS] Consumable data updated:', data.length, 'instruments');
    }

    // ======================
    // GAS RENDERING
    // ======================
    function renderGasContainer() {
        var container = getContainer('gas-items-dynamic-container');
        if (!container) return;
        applyCatalog();

        // Load equipment from data attribute if not loaded yet
        if (ALL_EQUIPMENT.length === 0 && container.dataset.equipment) {
            try {
                ALL_EQUIPMENT = JSON.parse(container.dataset.equipment);
                console.log('[Gas JS] Loaded', ALL_EQUIPMENT.length, 'equipment from DB');
            } catch (e) {
                console.log('[Gas JS] Error parsing equipment data:', e);
            }
        }

        var html = '<div style="background:var(--panel-bg);border-radius:10px;border:1px solid var(--panel-border);padding:16px;margin-bottom:16px;">';
        html += '<div style="color:var(--panel-heading);font-size:14px;font-weight:600;margin-bottom:14px;">الغازات المطلوبة / Required Gases</div>';

        // Equipment selector
        html += '<div style="margin-bottom:16px;">';
        html += '<label style="color:var(--panel-text-muted);font-size:12px;display:block;margin-bottom:6px;">اختر الجهاز / Select Equipment</label>';
        html += '<div style="display:flex;gap:8px;">';
        html += '<select id="gas_equipment_select" class="w-full" style="flex:2;padding:10px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
        var filteredEquipment = ALL_EQUIPMENT.filter(function (eq) {
            return GAS_EQUIPMENT_CODES.indexOf(eq.code) !== -1;
        });
        html += buildSelectOptions(filteredEquipment.map(function (eq) {
            return { value: eq.id, label: eq.code + (eq.name ? ' - ' + eq.name : '') };
        }), '', '-- اختر جهاز --');
        html += '</select>';
        html += '<button type="button" id="gas_add_equipment_btn" style="background:var(--panel-accent);color:#fff;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;">+ اضافة</button>';
        html += '</div>';
        html += '</div>';

        // Equipment items list
        if (gasEquipmentItems.length === 0) {
            html += '<div style="padding:20px;text-align:center;color:var(--panel-text-dim);font-size:13px;border:1px dashed var(--panel-border);border-radius:8px;">اختار جهاز واضغط "اضافة" لاضافة غازات</div>';
        } else {
            html += '<div id="gas-equipment-list">';
            for (var i = 0; i < gasEquipmentItems.length; i++) {
                html += renderGasEquipmentItem(gasEquipmentItems[i], i);
            }
            html += '</div>';
        }

        html += '</div>';
        container.innerHTML = html;
        bindGasEvents();
    }

    function renderGasEquipmentItem(item, index) {
        var html = '<div style="background:var(--panel-bg-inner);border-radius:8px;border:1px solid var(--panel-border);padding:14px;margin-bottom:12px;" data-gas-eq-index="' + index + '">';
        html += '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">';
        html += '<span style="color:var(--panel-highlight);font-size:13px;font-weight:600;">' + item.equipmentLabel + '</span>';
        html += '<button type="button" onclick="window.removeGasEquipment(' + index + ')" style="background:#dc2626;color:#fff;border:none;width:28px;height:28px;border-radius:6px;cursor:pointer;font-size:14px;">✕</button>';
        html += '</div>';

        // Gases for this equipment
        html += '<div style="margin-bottom:8px;">';
        html += '<label style="color:var(--panel-text-muted);font-size:11px;display:block;margin-bottom:6px;">الغازات / Gases</label>';

        for (var j = 0; j < item.gases.length; j++) {
            var gas = item.gases[j];
            html += '<div style="display:flex;gap:8px;margin-bottom:8px;align-items:center;" data-gas-index="' + j + '">';
            html += '<select data-gas-select style="flex:2;padding:8px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:12px;" onchange="window.updateGasType(' + index + ',' + j + ',this.value)">';
            html += buildSelectOptions(GAS_OPTIONS, gas.gas_type, '-- اختر الغاز --', function (v) { return stockSuffix('gas', null, null, v); });
            html += '</select>';
            html += '<input type="number" value="' + (gas.quantity || '') + '" min="1" placeholder="الكمية" style="width:80px;padding:8px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);text-align:center;font-size:12px;" onchange="window.updateGasQty(' + index + ',' + j + ',this.value)">';
            html += '<button type="button" onclick="window.removeGasFromEquipment(' + index + ',' + j + ')" style="background:#dc2626;color:#fff;border:none;width:28px;height:28px;border-radius:6px;cursor:pointer;font-size:14px;">✕</button>';
            html += '</div>';
        }

        html += '</div>';
        html += '<button type="button" onclick="window.addGasToEquipment(' + index + ')" style="background:#10b981;color:#fff;border:none;padding:6px 14px;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600;">+ اضافة غاز آخر</button>';
        html += '</div>';
        return html;
    }

    function bindGasEvents() {
        var addBtn = getContainer('gas_add_equipment_btn');
        if (addBtn) {
            addBtn.onclick = function () {
                var select = getContainer('gas_equipment_select');
                if (!select || !select.value) {
                    alert('اختار جهاز اولاً');
                    return;
                }
                var exists = gasEquipmentItems.some(function (e) { return e.equipmentId == select.value; });
                if (exists) {
                    alert('هذا الجهاز موجود بالفعل');
                    return;
                }
                var label = select.options[select.selectedIndex].text;
                gasEquipmentItems.push({
                    id: nextGasId++,
                    equipmentId: select.value,
                    equipmentLabel: label,
                    gases: [{ gas_type: '', quantity: 1 }]
                });
                renderGasContainer();
                updateGasHiddenField();
            };
        }
    }

    // ======================
    // INK RENDERING
    // ======================
    function renderInkContainer() {
        var container = getContainer('ink-printers-container');
        if (!container) return;
        applyCatalog();

        var html = '<div style="background:var(--panel-bg);border-radius:10px;border:1px solid var(--panel-border);padding:16px;margin-bottom:16px;">';
        html += '<div style="color:var(--panel-heading);font-size:14px;font-weight:600;margin-bottom:14px;">الطابعات والأحبار / Printers & Inks</div>';

        // Printer selector
        html += '<div style="margin-bottom:16px;">';
        html += '<label style="color:var(--panel-text-muted);font-size:12px;display:block;margin-bottom:6px;">اختار الطابعة / Select Printer</label>';
        html += '<div style="display:flex;gap:8px;">';
        html += '<select id="ink_printer_select" class="w-full" style="flex:2;padding:10px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
        html += buildSelectOptions(ALL_PRINTERS, '', '-- اختر طابعة --');
        html += '</select>';
        html += '<button type="button" id="ink_add_printer_btn" style="background:#10b981;color:#fff;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;">+ اضافة</button>';
        html += '</div>';
        html += '</div>';

        // Printers list
        if (inkPrinters.length === 0) {
            html += '<div style="padding:20px;text-align:center;color:var(--panel-text-dim);font-size:13px;border:1px dashed var(--panel-border);border-radius:8px;">اختار طابعة واضغط "اضافة"</div>';
        } else {
            html += '<div id="ink-printers-list">';
            for (var i = 0; i < inkPrinters.length; i++) {
                html += renderInkPrinterItem(inkPrinters[i], i);
            }
            html += '</div>';
        }

        html += '</div>';
        container.innerHTML = html;
        bindInkEvents();
    }

    function renderInkPrinterItem(item, index) {
        var html = '<div style="background:var(--panel-bg-inner);border-radius:8px;border:1px solid var(--panel-border);padding:14px;margin-bottom:12px;" data-printer-index="' + index + '">';

        // Header: printer name + remove button
        html += '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">';
        html += '<span style="color:var(--panel-highlight);font-size:13px;font-weight:600;">' + item.printer + '</span>';
        html += '<button type="button" onclick="window.removeInkPrinter(' + index + ')" style="background:#dc2626;color:#fff;border:none;width:28px;height:28px;border-radius:6px;cursor:pointer;font-size:14px;">✕</button>';
        html += '</div>';

        // Ink name (auto-filled, read-only) + Quantity
        html += '<div style="background:var(--panel-bg);border-radius:6px;padding:12px;margin-bottom:10px;">';
        html += '<div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">';

        // Ink label
        html += '<div style="flex:1;min-width:120px;">';
        html += '<label style="color:var(--panel-text-muted);font-size:10px;display:block;margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px;">الحبر / Ink</label>';
        html += '<span style="color:var(--panel-text);font-size:13px;font-weight:600;">' + item.ink + '</span>';
        if (item.is_set) {
            html += ' <span style="background:#10b981;color:#fff;font-size:9px;padding:2px 6px;border-radius:4px;font-weight:700;">SET</span>';
        }
        html += '</div>';

        html += '</div>';

        // Colors picker: dropdown adds a qty row per color (all 4 always available)
        {
            var chosen = item.colors || [];
            var chosenValues = chosen.map(function (c) { return c.color; });
            var available = INK_COLORS.filter(function (col) { return chosenValues.indexOf(col.value) === -1; });
            var noneLeft = available.length === 0;

            html += '<div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--panel-border);">';
            html += '<label style="color:var(--panel-text-muted);font-size:11px;font-weight:600;display:block;margin-bottom:6px;">الألوان والكميات / Colors & Quantities</label>';

            // Add-color dropdown + button
            html += '<div style="display:flex;gap:8px;margin-bottom:10px;">';
            html += '<select id="ink_color_select_' + index + '" style="flex:1;padding:8px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;"' + (noneLeft ? ' disabled' : '') + '>';
            if (noneLeft) {
                html += '<option value="">-- كل الألوان مضافة / all colors added --</option>';
            } else {
                html += '<option value="">-- اختر لون / select color --</option>';
                for (var ci = 0; ci < available.length; ci++) {
                    html += '<option value="' + available[ci].value + '">' + available[ci].ar + ' / ' + available[ci].en + '</option>';
                }
            }
            html += '</select>';
            html += '<button type="button" onclick="window.addInkColor(' + index + ')" style="background:#10b981;color:#fff;border:none;padding:8px 16px;border-radius:6px;cursor:' + (noneLeft ? 'not-allowed' : 'pointer') + ';font-size:13px;font-weight:600;opacity:' + (noneLeft ? '.5' : '1') + ';"' + (noneLeft ? ' disabled' : '') + '>+ اضافة</button>';
            html += '</div>';

            // Chosen color rows
            if (chosen.length === 0) {
                html += '<div style="padding:12px;text-align:center;color:var(--panel-text-dim);font-size:12px;border:1px dashed var(--panel-border);border-radius:6px;">اختر لون واضغط "اضافة" / add at least one color</div>';
            } else {
                for (var k = 0; k < chosen.length; k++) {
                    var meta = inkColorMeta(chosen[k].color);
                    html += '<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;background:var(--panel-bg);border-radius:6px;padding:8px 10px;">';
                    html += '<span style="width:16px;height:16px;border-radius:4px;flex:0 0 auto;background:' + meta.hex + ';border:1px solid rgba(0,0,0,.25);"></span>';
                    html += '<span style="flex:1;color:var(--panel-text);font-size:13px;font-weight:600;">' + meta.ar + ' / ' + meta.en + '</span>';
                    html += stockBadge('ink', item.ink, chosen[k].color, null);
                    html += '<label style="color:var(--panel-text-muted);font-size:10px;text-transform:uppercase;letter-spacing:.5px;">الكمية / Qty</label>';
                    html += '<input type="number" value="' + (chosen[k].qty || 1) + '" min="1" style="width:80px;padding:8px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);text-align:center;font-size:13px;font-weight:600;" onchange="window.updateInkColorQty(' + index + ',' + k + ',this.value)">';
                    html += '<button type="button" onclick="window.removeInkColor(' + index + ',' + k + ')" style="background:#dc2626;color:#fff;border:none;width:26px;height:26px;border-radius:6px;cursor:pointer;font-size:13px;flex:0 0 auto;">✕</button>';
                    html += '</div>';
                }
            }

            html += '</div>';
        }

        // Per-printer Ink Level Photo
        html += '<div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--panel-border);">';
        html += '<label style="color:var(--panel-text-muted);font-size:11px;font-weight:600;display:block;margin-bottom:6px;">صورة مستوى الحبر / Ink Level Photo</label>';
        html += '<div style="display:flex;align-items:flex-start;gap:10px;">';
        html += '<div style="flex:1;min-width:0;">';
        html += '<input type="file" accept="image/*,application/pdf" id="ink_photo_input_' + item.id + '" onchange="window.updateInkPhoto(' + item.id + ',this)" style="font-size:12px;color:var(--panel-text);">';
        html += '<div id="ink_photo_preview_' + item.id + '" style="margin-top:6px;font-size:11px;">';
        if (inkPrinterFiles[item.id]) {
            var f = inkPrinterFiles[item.id];
            html += '<span style="color:#10b981;">📎 ' + f.name + ' (' + Math.round(f.size / 1024) + ' KB)</span>';
        } else if (item.photo) {
            html += '<a href="/storage/' + item.photo + '" target="_blank" style="color:#fbbf24;text-decoration:none;">📎 صورة محفوظة / View existing photo</a>';
        } else {
            html += '<span style="color:var(--panel-text-dim);">لم يتم رفع صورة بعد / No photo uploaded</span>';
        }
        html += '</div>';
        html += '</div>';
        html += '<a href="/images/ink-report-example.png" target="_blank" title="مثال: شكل التقرير المطلوب / Example report" style="flex:0 0 auto;display:block;border:1px solid rgba(245,158,11,0.35);border-radius:6px;overflow:hidden;background:rgba(245,158,11,0.04);text-decoration:none;">';
        html += '<img src="/images/ink-report-example.png" alt="Example" style="display:block;width:180px;height:auto;">';
        html += '</a>';
        html += '</div>';
        html += '</div>';

        html += '</div>';
        html += '</div>';
        return html;
    }

    function bindInkEvents() {
        var addBtn = getContainer('ink_add_printer_btn');
        if (addBtn) {
            addBtn.onclick = function () {
                var select = getContainer('ink_printer_select');
                if (!select || !select.value) {
                    alert('اختار طابعة اولاً');
                    return;
                }
                var exists = inkPrinters.some(function (p) { return p.printer === select.value; });
                if (exists) {
                    alert('هذه الطابعة موجودة بالفعل');
                    return;
                }
                var config = PRINTER_CARTRIDGES[select.value] || { ink: '-', is_set: false };
                inkPrinters.push({
                    id: nextPrinterId++,
                    printer: select.value,
                    ink: config.ink,
                    is_set: config.is_set,
                    colors: [],
                    photo: ''
                });
                renderInkContainer();
                updateInkHiddenField();
            };
        }
    }

    // ======================
    // GLOBAL FUNCTIONS (called from HTML)
    // ======================
    window.removeGasEquipment = function (index) {
        gasEquipmentItems.splice(index, 1);
        renderGasContainer();
        updateGasHiddenField();
    };

    window.addGasToEquipment = function (eqIndex) {
        gasEquipmentItems[eqIndex].gases.push({ gas_type: '', quantity: 1 });
        renderGasContainer();
        updateGasHiddenField();
    };

    window.removeGasFromEquipment = function (eqIndex, gasIndex) {
        gasEquipmentItems[eqIndex].gases.splice(gasIndex, 1);
        renderGasContainer();
        updateGasHiddenField();
    };

    window.updateGasType = function (eqIndex, gasIndex, value) {
        gasEquipmentItems[eqIndex].gases[gasIndex].gas_type = value;
        updateGasHiddenField();
    };

    window.updateGasQty = function (eqIndex, gasIndex, value) {
        gasEquipmentItems[eqIndex].gases[gasIndex].quantity = parseInt(value) || 0;
        updateGasHiddenField();
    };

    window.removeInkPrinter = function (index) {
        var removed = inkPrinters[index];
        if (removed && removed.id) {
            delete inkPrinterFiles[removed.id];
        }
        inkPrinters.splice(index, 1);
        renderInkContainer();
        updateInkHiddenField();
    };

    window.updateInkPhoto = function (printerId, input) {
        var preview = document.getElementById('ink_photo_preview_' + printerId);
        if (input.files && input.files[0]) {
            var file = input.files[0];
            inkPrinterFiles[printerId] = file;
            if (preview) {
                preview.innerHTML = '<span style="color:#10b981;">📎 ' + file.name + ' (' + Math.round(file.size / 1024) + ' KB)</span>';
            }
        } else {
            delete inkPrinterFiles[printerId];
            if (preview) {
                preview.innerHTML = '<span style="color:var(--panel-text-dim);">لم يتم رفع صورة بعد / No photo uploaded</span>';
            }
        }
    };

    window.addInkColor = function (index) {
        var select = document.getElementById('ink_color_select_' + index);
        if (!select || !select.value) {
            alert('اختر لون اولاً');
            return;
        }
        if (!inkPrinters[index].colors) {
            inkPrinters[index].colors = [];
        }
        var exists = inkPrinters[index].colors.some(function (c) { return c.color === select.value; });
        if (exists) {
            return;
        }
        inkPrinters[index].colors.push({ color: select.value, qty: 1 });
        renderInkContainer();
        updateInkHiddenField();
    };

    window.removeInkColor = function (index, colorIndex) {
        if (inkPrinters[index] && inkPrinters[index].colors) {
            inkPrinters[index].colors.splice(colorIndex, 1);
        }
        renderInkContainer();
        updateInkHiddenField();
    };

    window.updateInkColorQty = function (index, colorIndex, value) {
        if (inkPrinters[index] && inkPrinters[index].colors && inkPrinters[index].colors[colorIndex]) {
            inkPrinters[index].colors[colorIndex].qty = parseInt(value) || 1;
        }
        updateInkHiddenField();
    };

    // ======================
    // CONSUMABLE RENDERING
    // ======================
    function renderConsumableContainer() {
        var container = getContainer('consumable-items-container');
        if (!container) return;
        applyCatalog();

        var html = '<div style="background:var(--panel-bg);border-radius:10px;border:1px solid var(--panel-border);padding:16px;margin-bottom:16px;">';
        html += '<div style="color:var(--panel-heading);font-size:14px;font-weight:600;margin-bottom:14px;">\u0627\u0644\u0645\u0633\u062a\u0647\u0644\u0643\u0627\u062a \u0627\u0644\u0645\u0637\u0644\u0648\u0628\u0629 / Required Consumables</div>';

        // Instrument selector
        html += '<div style="margin-bottom:16px;">';
        html += '<label style="color:var(--panel-text-muted);font-size:12px;display:block;margin-bottom:6px;">\u0627\u062e\u062a\u0631 \u0627\u0644\u062c\u0647\u0627\u0632 / Select Instrument</label>';
        html += '<div style="display:flex;gap:8px;">';
        html += '<select id="consumable_instrument_select" class="w-full" style="flex:2;padding:10px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
        html += buildSelectOptions(instrumentsForUser(), '', '-- \u0627\u062e\u062a\u0631 \u062c\u0647\u0627\u0632 --');
        html += '</select>';
        html += '<button type="button" id="consumable_add_instrument_btn" style="background:var(--panel-accent);color:#fff;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;">+ \u0627\u0636\u0627\u0641\u0629</button>';
        html += '</div>';
        html += '</div>';

        // Instrument items list
        if (consumableInstrumentItems.length === 0) {
            html += '<div style="padding:20px;text-align:center;color:var(--panel-text-dim);font-size:13px;border:1px dashed var(--panel-border);border-radius:8px;">\u0627\u062e\u062a\u0627\u0631 \u062c\u0647\u0627\u0632 \u0648\u0627\u0636\u063a\u0637 "\u0627\u0636\u0627\u0641\u0629" \u0644\u0627\u0636\u0627\u0641\u0629 \u0645\u0633\u062a\u0647\u0644\u0643\u0627\u062a</div>';
        } else {
            html += '<div id="consumable-instrument-list">';
            for (var i = 0; i < consumableInstrumentItems.length; i++) {
                html += renderConsumableInstrumentItem(consumableInstrumentItems[i], i);
            }
            html += '</div>';
        }

        html += '</div>';
        container.innerHTML = html;
        bindConsumableEvents();
    }

    function renderConsumableInstrumentItem(item, index) {
        var consumableOptions = CONSUMABLE_INSTRUMENTS[item.instrument] || [];
        var html = '<div style="background:var(--panel-bg-inner);border-radius:8px;border:1px solid var(--panel-border);padding:14px;margin-bottom:12px;" data-cons-eq-index="' + index + '">';
        html += '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">';
        html += '<span style="color:var(--panel-highlight);font-size:13px;font-weight:600;">' + item.instrument + '</span>';
        html += '<button type="button" onclick="window.removeConsumableInstrument(' + index + ')" style="background:#dc2626;color:#fff;border:none;width:28px;height:28px;border-radius:6px;cursor:pointer;font-size:14px;">\u2715</button>';
        html += '</div>';

        // Consumables for this instrument
        html += '<div style="margin-bottom:8px;">';
        html += '<label style="color:var(--panel-text-muted);font-size:11px;display:block;margin-bottom:6px;">\u0627\u0644\u0645\u0633\u062a\u0647\u0644\u0643\u0627\u062a / Consumables</label>';

        for (var j = 0; j < item.consumables.length; j++) {
            var cons = item.consumables[j];
            html += '<div style="display:flex;gap:8px;margin-bottom:8px;align-items:center;" data-cons-index="' + j + '">';
            html += '<select data-cons-select style="flex:2;padding:8px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:12px;" onchange="window.updateConsumableName(' + index + ',' + j + ',this.value)">';
            html += buildSelectOptions(consumableOptions, cons.name, '-- \u0627\u062e\u062a\u0631 \u0627\u0644\u0645\u0633\u062a\u0647\u0644\u0643 --', function (v) { return stockSuffix('consumable', item.instrument, null, v); });
            html += '</select>';
            html += '<input type="number" value="' + (cons.quantity || '') + '" min="1" placeholder="\u0627\u0644\u0643\u0645\u064a\u0629" style="width:80px;padding:8px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);text-align:center;font-size:12px;" onchange="window.updateConsumableQty(' + index + ',' + j + ',this.value)">';
            html += '<button type="button" onclick="window.removeConsumableFromInstrument(' + index + ',' + j + ')" style="background:#dc2626;color:#fff;border:none;width:28px;height:28px;border-radius:6px;cursor:pointer;font-size:14px;">\u2715</button>';
            html += '</div>';
        }

        html += '</div>';
        html += '<button type="button" onclick="window.addConsumableToInstrument(' + index + ')" style="background:#10b981;color:#fff;border:none;padding:6px 14px;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600;">+ \u0627\u0636\u0627\u0641\u0629 \u0645\u0633\u062a\u0647\u0644\u0643 \u0622\u062e\u0631</button>';
        html += '</div>';
        return html;
    }

    function bindConsumableEvents() {
        var addBtn = getContainer('consumable_add_instrument_btn');
        if (addBtn) {
            addBtn.onclick = function () {
                var select = getContainer('consumable_instrument_select');
                if (!select || !select.value) {
                    alert('\u0627\u062e\u062a\u0627\u0631 \u062c\u0647\u0627\u0632 \u0627\u0648\u0644\u0627\u064b');
                    return;
                }
                var exists = consumableInstrumentItems.some(function (e) { return e.instrument === select.value; });
                if (exists) {
                    alert('\u0647\u0630\u0627 \u0627\u0644\u062c\u0647\u0627\u0632 \u0645\u0648\u062c\u0648\u062f \u0628\u0627\u0644\u0641\u0639\u0644');
                    return;
                }
                consumableInstrumentItems.push({
                    id: nextConsumableId++,
                    instrument: select.value,
                    consumables: [{ name: '', quantity: 1 }]
                });
                renderConsumableContainer();
                updateConsumableHiddenField();
            };
        }
    }

    // Consumable global functions
    window.removeConsumableInstrument = function (index) {
        consumableInstrumentItems.splice(index, 1);
        renderConsumableContainer();
        updateConsumableHiddenField();
    };

    window.addConsumableToInstrument = function (instIndex) {
        consumableInstrumentItems[instIndex].consumables.push({ name: '', quantity: 1 });
        renderConsumableContainer();
        updateConsumableHiddenField();
    };

    window.removeConsumableFromInstrument = function (instIndex, consIndex) {
        consumableInstrumentItems[instIndex].consumables.splice(consIndex, 1);
        renderConsumableContainer();
        updateConsumableHiddenField();
    };

    window.updateConsumableName = function (instIndex, consIndex, value) {
        consumableInstrumentItems[instIndex].consumables[consIndex].name = value;
        updateConsumableHiddenField();
    };

    window.updateConsumableQty = function (instIndex, consIndex, value) {
        consumableInstrumentItems[instIndex].consumables[consIndex].quantity = parseInt(value) || 0;
        updateConsumableHiddenField();
    };

    // ======================
    // OTHER ITEMS RENDERING ("أخرى / Other" supply type)
    // ======================
    function updateOtherHiddenField() {
        var field = getContainer('other_items_json_field');
        if (!field) return;
        var data = otherItems.map(function (it) {
            return { name: it.name, quantity: parseInt(it.quantity) || 0 };
        });
        field.value = JSON.stringify(data);
    }

    function renderOtherContainer() {
        var container = getContainer('other-items-container');
        if (!container) return;
        applyCatalog();

        var html = '<div style="background:var(--panel-bg);border-radius:10px;border:1px solid var(--panel-border);padding:16px;margin-bottom:16px;">';
        html += '<div style="color:var(--panel-heading);font-size:14px;font-weight:600;margin-bottom:14px;">الأصناف الأخرى / Other Items</div>';

        // Item selector (predefined + custom) + add button
        html += '<div style="margin-bottom:16px;">';
        html += '<label style="color:var(--panel-text-muted);font-size:12px;display:block;margin-bottom:6px;">اختر صنف / Select Item</label>';
        html += '<div style="display:flex;gap:8px;">';
        html += '<select id="other_item_select" onchange="window.onOtherSelectChange()" style="flex:2;padding:10px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
        html += '<option value="">-- اختر صنف --</option>';
        for (var i = 0; i < OTHER_ITEMS.length; i++) {
            html += '<option value="' + OTHER_ITEMS[i].value + '">' + OTHER_ITEMS[i].label + stockSuffix('other', null, null, OTHER_ITEMS[i].value) + '</option>';
        }
        html += '<option value="__custom__">أخرى / Other (اكتب صنف جديد)</option>';
        html += '</select>';
        html += '<button type="button" id="other_add_btn" style="background:#10b981;color:#fff;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;">+ اضافة</button>';
        html += '</div>';
        html += '<input type="text" id="other_custom_name" placeholder="اكتب اسم الصنف / Type item name" style="display:none;margin-top:8px;width:100%;padding:10px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
        html += '</div>';

        // Chosen items list
        if (otherItems.length === 0) {
            html += '<div style="padding:20px;text-align:center;color:var(--panel-text-dim);font-size:13px;border:1px dashed var(--panel-border);border-radius:8px;">اختر صنف واضغط "اضافة" / add at least one item</div>';
        } else {
            for (var k = 0; k < otherItems.length; k++) {
                var it = otherItems[k];
                html += '<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;background:var(--panel-bg-inner);border-radius:6px;padding:8px 10px;">';
                html += '<span style="flex:1;color:var(--panel-text);font-size:13px;font-weight:600;">' + it.name + '</span>';
                html += stockBadge('other', null, null, it.name);
                html += '<label style="color:var(--panel-text-muted);font-size:10px;text-transform:uppercase;letter-spacing:.5px;">الكمية / Qty</label>';
                html += '<input type="number" value="' + (it.quantity || 1) + '" min="1" style="width:80px;padding:8px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);text-align:center;font-size:13px;font-weight:600;" onchange="window.updateOtherItemQty(' + k + ',this.value)">';
                html += '<button type="button" onclick="window.removeOtherItem(' + k + ')" style="background:#dc2626;color:#fff;border:none;width:26px;height:26px;border-radius:6px;cursor:pointer;font-size:13px;flex:0 0 auto;">✕</button>';
                html += '</div>';
            }
        }

        html += '</div>';
        container.innerHTML = html;
        bindOtherEvents();
    }

    function bindOtherEvents() {
        var addBtn = getContainer('other_add_btn');
        if (!addBtn) return;
        addBtn.onclick = function () {
            var select = getContainer('other_item_select');
            if (!select || !select.value) {
                alert('اختر صنف اولاً');
                return;
            }
            var name;
            if (select.value === '__custom__') {
                var customInput = getContainer('other_custom_name');
                name = customInput ? customInput.value.trim() : '';
                if (!name) { alert('اكتب اسم الصنف'); return; }
            } else {
                name = select.value;
            }
            var exists = otherItems.some(function (it) { return it.name === name; });
            if (exists) { alert('هذا الصنف موجود بالفعل'); return; }
            otherItems.push({ id: nextOtherId++, name: name, quantity: 1 });
            renderOtherContainer();
            updateOtherHiddenField();
        };
    }

    window.onOtherSelectChange = function () {
        var select = getContainer('other_item_select');
        var customInput = getContainer('other_custom_name');
        if (select && customInput) {
            customInput.style.display = (select.value === '__custom__') ? 'block' : 'none';
        }
    };

    window.removeOtherItem = function (index) {
        otherItems.splice(index, 1);
        renderOtherContainer();
        updateOtherHiddenField();
    };

    window.updateOtherItemQty = function (index, value) {
        if (otherItems[index]) {
            otherItems[index].quantity = parseInt(value) || 1;
        }
        updateOtherHiddenField();
    };

    // ======================
    // FORM SUBMISSION HOOK (XHR interceptor for Nova 4 / Inertia)
    // ======================
    (function () {
        var origOpen = XMLHttpRequest.prototype.open;
        var origSend = XMLHttpRequest.prototype.send;

        XMLHttpRequest.prototype.open = function (method, url) {
            this._gasMethod = method;
            this._gasUrl = url;
            return origOpen.apply(this, arguments);
        };

        XMLHttpRequest.prototype.send = function (data) {
            var method = (this._gasMethod || '').toUpperCase();
            var isWriteMethod = method === 'POST' || method === 'PUT' || method === 'PATCH';
            if (isWriteMethod && data instanceof FormData) {
                updateGasHiddenField();
                updateInkHiddenField();
                updateConsumableHiddenField();
                updateOtherHiddenField();

                var gasField = getContainer('gas_items_json_field');
                var inkField = getContainer('ink_printers_json_field');
                var consumableField = getContainer('consumable_items_json_field');

                if (gasField && gasField.value) {
                    data.set('gas_items_json', gasField.value);
                    console.log('[Gas JS] Injected gas_items_json into POST');
                }
                if (inkField && inkField.value) {
                    data.set('ink_printers_json', inkField.value);
                    console.log('[Gas JS] Injected ink_printers_json into POST');
                }
                // Inject per-printer ink-level photos, indexed in the same order as the JSON
                var injectedPhotos = 0;
                inkPrinters.forEach(function (p, idx) {
                    if (p && p.id && inkPrinterFiles[p.id]) {
                        data.set('ink_photos[' + idx + ']', inkPrinterFiles[p.id]);
                        injectedPhotos++;
                    }
                });
                if (injectedPhotos > 0) {
                    console.log('[Gas JS] Injected', injectedPhotos, 'ink-level photo(s)');
                }
                if (consumableField && consumableField.value) {
                    data.set('consumable_items_json', consumableField.value);
                    console.log('[Gas JS] Injected consumable_items_json into POST');
                }
                var otherField = getContainer('other_items_json_field');
                if (otherField && otherField.value) {
                    data.set('other_items_json', otherField.value);
                    console.log('[Gas JS] Injected other_items_json into POST');
                }
            }
            return origSend.apply(this, arguments);
        };

        console.log('[Gas JS] XHR interceptor installed');
    })();

    // ======================
    // MAIN WATCHER
    // ======================
    var lastSupplyType = null;
    var watching = false;

    function startWatching() {
        if (watching) return;
        watching = true;

        setInterval(function () {
            var gasContainer = getContainer('gas-items-dynamic-container');
            var inkContainer = getContainer('ink-printers-container');
            var consumableContainer = getContainer('consumable-items-container');
            var otherContainer = getContainer('other-items-container');
            var supplyType = getSupplyTypeValue();

            if (!gasContainer && !inkContainer && !consumableContainer && !otherContainer) {
                lastSupplyType = null;
                return;
            }

            // Load existing data from hidden fields (on edit/update)
            if (!existingDataLoaded) {
                existingDataLoaded = true;
                try {
                    var gasField = getContainer('gas_items_json_field');
                    if (gasField && gasField.value) {
                        var parsed = JSON.parse(gasField.value);
                        if (Array.isArray(parsed) && parsed.length > 0) {
                            gasEquipmentItems = parsed.map(function (g, i) {
                                return {
                                    id: i + 1,
                                    equipmentId: g.equipment_id || g.equipmentId || '',
                                    equipmentLabel: g.equipment_label || g.equipmentLabel || ('Equipment ' + (i + 1)),
                                    gases: (g.gases || []).map(function (gas) {
                                        return { gas_type: gas.gas_type || '', quantity: gas.quantity || 0 };
                                    })
                                };
                            });
                            nextGasId = gasEquipmentItems.length + 1;
                            console.log('[Gas JS] Loaded existing gas items:', gasEquipmentItems.length);
                        }
                    }
                    var inkField = getContainer('ink_printers_json_field');
                    if (inkField && inkField.value) {
                        var parsedInk = JSON.parse(inkField.value);
                        if (Array.isArray(parsedInk) && parsedInk.length > 0) {
                            inkPrinters = parsedInk.map(function (p) {
                                var cartridge = PRINTER_CARTRIDGES[p.printer] || {};
                                var colors = Array.isArray(p.colors) ? p.colors.map(function (c) {
                                    return { color: c.color, qty: parseInt(c.qty) || 1 };
                                }) : [];
                                // Legacy records (single qty + extra_black) -> fold into a black entry
                                if (colors.length === 0 && (p.qty || p.extra_black)) {
                                    var blackQty = (parseInt(p.qty) || 0) + (p.extra_black ? (parseInt(p.extra_black_qty) || 0) : 0);
                                    if (blackQty > 0) {
                                        colors = [{ color: 'black', qty: blackQty }];
                                    }
                                }
                                return {
                                    id: nextPrinterId++,
                                    printer: p.printer || '',
                                    ink: p.ink || cartridge.ink || '',
                                    is_set: p.is_set !== undefined ? p.is_set : (cartridge.is_set || false),
                                    colors: colors,
                                    photo: p.photo || ''
                                };
                            });
                            console.log('[Gas JS] Loaded existing ink printers:', inkPrinters.length);
                        }
                    }
                    var consField = getContainer('consumable_items_json_field');
                    if (consField && consField.value) {
                        var parsedCons = JSON.parse(consField.value);
                        if (Array.isArray(parsedCons) && parsedCons.length > 0) {
                            consumableInstrumentItems = parsedCons.map(function (g, i) {
                                return {
                                    id: i + 1,
                                    instrument: g.instrument || '',
                                    consumables: (g.consumables || []).map(function (c) {
                                        return { name: c.name || '', quantity: c.quantity || 0 };
                                    })
                                };
                            });
                            console.log('[Gas JS] Loaded existing consumable items:', consumableInstrumentItems.length);
                        }
                    }
                    var otherField = getContainer('other_items_json_field');
                    if (otherField && otherField.value) {
                        var parsedOther = JSON.parse(otherField.value);
                        if (Array.isArray(parsedOther) && parsedOther.length > 0) {
                            otherItems = parsedOther.map(function (it, i) {
                                return { id: i + 1, name: it.name || '', quantity: it.quantity || 0 };
                            });
                            nextOtherId = otherItems.length + 1;
                            console.log('[Gas JS] Loaded existing other items:', otherItems.length);
                        }
                    }
                } catch (e) {
                    console.log('[Gas JS] Error loading existing data:', e);
                }
            }

            if (supplyType !== lastSupplyType) {
                lastSupplyType = supplyType;

                if (supplyType === 'gas' && gasContainer) {
                    gasContainer.style.display = 'block';
                    renderGasContainer();
                } else if (gasContainer) {
                    gasContainer.style.display = 'none';
                }

                if (supplyType === 'ink' && inkContainer) {
                    inkContainer.style.display = 'block';
                    renderInkContainer();
                } else if (inkContainer) {
                    inkContainer.style.display = 'none';
                }

                if (supplyType === 'consumable' && consumableContainer) {
                    consumableContainer.style.display = 'block';
                    renderConsumableContainer();
                } else if (consumableContainer) {
                    consumableContainer.style.display = 'none';
                }

                if (supplyType === 'other' && otherContainer) {
                    otherContainer.style.display = 'block';
                    renderOtherContainer();
                } else if (otherContainer) {
                    otherContainer.style.display = 'none';
                }
            }
        }, 300);
    }

    startWatching();
})();
