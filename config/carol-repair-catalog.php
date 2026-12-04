<?php

return [
    'categories' => [
        'ac' => [
            'label' => 'Air conditioning',
            'match' => ['aircon', 'air con', 'air conditioner', 'air conditioning', 'aircon unit', 'split type', 'window type', 'aircon compressor', 'ac', 'a c', 'hvac', 'ac unit', 'ac not cooling', 'ac fan motor', 'aircon not cooling', 'aircon drain'],
            'materials' => [
                'Model-matched filter, capacitor, fan motor, or control board as diagnosed',
                'Compatible condensate hose and fittings for a drain fault',
                'Correct unit type, capacity, dimensions, and installation scope for replacement',
            ],
            'supplier_keys' => ['alsons_tabaco', 'sm_appliance', 'alsons_legazpi', 'daraga_home_depot'],
        ],
        'tv' => [
            'label' => 'Television',
            'match' => ['tv', 'television', 'smart tv', 'tv screen', 'tv remote', 'tv panel', 'tv board', 'backlight'],
            'materials' => [
                'Model-matched power board, main board, backlight, or display panel as diagnosed',
                'Compatible remote, cable, or mount if needed',
                'Screen size, mount compatibility, and warranty for replacement',
            ],
            'supplier_keys' => ['alsons_tabaco', 'sm_appliance', 'alsons_legazpi', 'daraga_home_depot'],
        ],
        'refrigerator' => [
            'label' => 'Refrigeration',
            'match' => ['refrigerator', 'fridge', 'freezer', 'mini fridge', 'door gasket', 'refrigerator compressor'],
            'materials' => [
                'Model-matched door gasket, thermostat, start relay, or compressor as diagnosed',
                'Capacity, cabinet space, and door clearance for replacement',
            ],
            'supplier_keys' => ['alsons_tabaco', 'sm_appliance', 'alsons_legazpi', 'daraga_home_depot'],
        ],
        'fan' => [
            'label' => 'Fans and ventilation',
            'match' => ['fan', 'electric fan', 'ceiling fan', 'desk fan', 'stand fan', 'wall fan', 'fan motor', 'exhaust fan', 'ventilation fan'],
            'materials' => [
                'Model-matched switch, capacitor, motor, blade, or guard as diagnosed',
                'Matching fan type, mount, and clearance if replacing the unit',
            ],
            'supplier_keys' => ['alsons_tabaco', 'sm_appliance', 'citihardware', 'wilcon'],
        ],
        'waterproofing' => [
            'label' => 'Waterproofing and seals',
            'match' => ['waterproofing', 'waterproof', 'membrane', 'shower membrane', 'shower floor leak', 'water seepage', 'seepage', 'moisture through wall', 'wall dampness'],
            'materials' => [
                'Compatible membrane and primer, if required by the system',
                'Matching drain collar, pipe collars, corner tape, and joint sealant as needed',
                'Matching finish and reinstatement materials where surfaces are removed',
            ],
            'supplier_keys' => ['citihardware', 'wilcon', 'five_m', 'fc_tile'],
        ],
        'drainage' => [
            'label' => 'Drains and waste pipes',
            'match' => ['drain', 'drainage', 'shower drain', 'floor drain', 'drain seal', 'drain pipe', 'waste pipe', 'p trap', 'trap seal', 'cleanout', 'slow drain', 'clogged drain', 'barado', 'kanal', 'sewer', 'septic'],
            'materials' => [
                'Matching drain body, seal, grate, flange, or cleanout as needed',
                'Correct waste pipe size, material, and matching fittings',
                'Compatible drain collar and waterproofing materials if the floor must be opened',
                'Matching replacement tiles, adhesive, and grout if disturbed',
            ],
            'supplier_keys' => ['citihardware', 'wilcon', 'five_m', 'king_james'],
        ],
        'fixtures' => [
            'label' => 'Bathroom fixtures',
            'match' => ['faucet', 'tap', 'gripo', 'sink', 'basin', 'lababo', 'shower', 'shower head', 'shower hose', 'toilet', 'inidoro', 'flush', 'bidet', 'cistern'],
            'materials' => [
                'Matching cartridge, washers, aerator, or fixture hose',
                'Compatible flush or fill valve, flapper, seat, and seals as needed',
                'Matching fixture dimensions, mounting, and connection size for replacement',
            ],
            'supplier_keys' => ['citihardware', 'wilcon', 'king_james', 'five_m'],
        ],
        'water_supply' => [
            'label' => 'Water supply and fittings',
            'match' => ['water pipe', 'supply pipe', 'pipe leak', 'leaking pipe', 'burst pipe', 'ppr', 'shutoff valve', 'isolation valve', 'check valve', 'supply line', 'water pressure', 'water tank', 'water pump', 'tubo', 'pipe', 'valve'],
            'materials' => [
                'Matching pressure-rated pipe by diameter and material',
                'Compatible elbows, tees, unions, reducers, and fittings as required',
                'Correct valves, flexible connectors, seals, clamps, or pipe hangers',
                'Model-matched float or pump part if applicable',
            ],
            'supplier_keys' => ['citihardware', 'wilcon', 'five_m', 'king_james'],
        ],
        'electrical' => [
            'label' => 'Electrical and lighting',
            'match' => ['electrical', 'wiring', 'wire', 'breaker', 'outlet', 'socket', 'switch', 'saksakan', 'ilaw', 'light', 'lighting', 'bulb', 'led driver', 'short circuit', 'rccb', 'rcbo', 'fuse', 'conduit', 'junction box', 'motion sensor', 'emergency light', 'no power'],
            'materials' => [
                'Matching switch, outlet, lamp, driver, or fixture as diagnosed',
                'Matching faceplate, box, conduit, clips, or connector as needed',
                'For circuit, wiring, or panel work, have an electrician confirm the compatible part and rating',
            ],
            'supplier_keys' => ['omni', 'citihardware', 'wilcon', 'five_m', 'ace'],
        ],
        'tile_finishes' => [
            'label' => 'Tiles, walls, and finishes',
            'match' => ['tile', 'tiles', 'baldosa', 'grout', 'flooring', 'floor', 'skirting', 'trim', 'adhesive', 'paint', 'ceiling board', 'gypsum board', 'wall patch', 'peeling paint', 'wall finish'],
            'materials' => [
                'Matching tile dimensions, finish, shade, and slip rating where applicable',
                'Compatible adhesive, grout, trim, or leveling material',
                'Matching patch material, primer, and paint for affected finishes',
            ],
            'supplier_keys' => ['fc_tile', 'citihardware', 'wilcon', 'five_m'],
        ],
        'door_window' => [
            'label' => 'Doors, windows, and locks',
            'match' => ['door', 'window', 'lock', 'lockset', 'door knob', 'doorknob', 'latch', 'hinge', 'deadbolt', 'cylinder', 'screen door', 'weatherstrip', 'susi', 'bintana', 'pinto'],
            'materials' => [
                'Matching lockset, cylinder, latch, hinge, strike plate, or handle',
                'Matching track, roller, seal, glass, or screen as needed',
                'Correct opening size, swing, finish, and mounting hardware for replacement',
            ],
            'supplier_keys' => ['ace', 'citihardware', 'wilcon', 'five_m', 'mr_diy'],
        ],
        'furniture' => [
            'label' => 'Furniture and room fittings',
            'match' => ['furniture', 'bed frame', 'bed', 'slat', 'mattress', 'cabinet', 'drawer', 'closet', 'wardrobe', 'table', 'chair', 'shelf', 'curtain rod', 'towel rack', 'mirror mount'],
            'materials' => [
                'Matching slats, brackets, furniture bolts, hinges, or drawer slides',
                'Matching mounts or fasteners for shelves, mirrors, curtains, and towel racks',
                'Correct dimensions and load capacity if replacing the furniture or fitting',
            ],
            'supplier_keys' => ['daraga_home_depot', 'ace', 'citihardware', 'mr_diy'],
        ],
        'building_exterior' => [
            'label' => 'Roof and exterior',
            'match' => ['roof', 'roofing', 'gutter', 'downspout', 'flashing', 'eaves', 'railing', 'fence', 'outdoor drain', 'outside wall'],
            'materials' => [
                'Matching roofing sheets, flashing, sealing washers, and fasteners',
                'Matching gutter sections, outlets, downspouts, and brackets',
                'Compatible sealant and patch or repainting materials as needed',
            ],
            'supplier_keys' => ['five_m', 'citihardware', 'wilcon'],
        ],
        'general_hardware' => [
            'label' => 'General hardware',
            'match' => ['hardware', 'fastener', 'screw', 'bolt', 'washer', 'anchor', 'bracket', 'sealant', 'silicone'],
            'materials' => [
                'Matching screws, bolts, washers, anchors, brackets, or clips as required',
                'Compatible sealant or adhesive for the surface and environment',
            ],
            'supplier_keys' => ['ace', 'citihardware', 'wilcon', 'five_m', 'mr_diy'],
        ],
    ],
    'suppliers' => [
        'citihardware' => [
            'name' => 'CitiHardware',
            'location' => 'Legazpi',
            'url' => 'https://citihardware.com/?store=citihardware-legazpi',
            'type' => 'catalog',
        ],
        'wilcon' => [
            'name' => 'Wilcon Depot',
            'location' => 'Legazpi and Daraga',
            'url' => 'https://shop.wilcon.com.ph/',
            'type' => 'catalog',
        ],
        'fc_tile' => [
            'name' => 'FC Tile Depot',
            'location' => 'Legazpi',
            'url' => 'https://fcgroup.ph/shopify.floorcenter/public/branches',
            'type' => 'quote',
        ],
        'five_m' => [
            'name' => 'Five M Hardware and Construction Supply',
            'location' => 'Tabaco',
            'url' => 'https://tabacocity.com.ph/2026/09/page/15/',
            'type' => 'quote',
        ],
        'king_james' => [
            'name' => 'King James Enterprises',
            'location' => 'Tabaco',
            'url' => 'https://region5.bfar.da.gov.ph/wp-content/uploads/2024/01/Procurement-Monitoring-Report-2nd-Semester-2022.pdf#page=19',
            'type' => 'quote',
        ],
        'mr_diy' => [
            'name' => 'MR.DIY',
            'location' => 'Tabaco',
            'url' => 'https://www.mrdiy.com/ph/storeopenings/230th-store-tabaco-city-albay-store',
            'type' => 'quote',
        ],
        'ace' => [
            'name' => 'ACE Hardware',
            'location' => 'SM City Legazpi',
            'url' => 'https://www.acehardware.ph/collections/home-hardware',
            'type' => 'catalog',
        ],
        'omni' => [
            'name' => 'OMNI Electrical Sales Bicol',
            'location' => 'Daraga',
            'url' => 'https://omniphilippines.com.ph/',
            'type' => 'quote',
        ],
        'alsons_tabaco' => [
            'name' => 'Alson’s Trading',
            'location' => 'Tabaco',
            'url' => 'https://www.alsonstrading.com/',
            'type' => 'catalog',
        ],
        'alsons_legazpi' => [
            'name' => 'Alson’s Trading',
            'location' => 'Legazpi',
            'url' => 'https://www.alsonstrading.com/',
            'type' => 'catalog',
        ],
        'sm_appliance' => [
            'name' => 'SM Appliance Center',
            'location' => 'SM City Legazpi',
            'url' => 'https://www.smappliance.com/',
            'type' => 'catalog',
        ],
        'daraga_home_depot' => [
            'name' => 'Daraga Home Depot',
            'location' => 'Daraga',
            'url' => 'https://daragahomedepot.com/',
            'type' => 'catalog',
        ],
    ],
];
