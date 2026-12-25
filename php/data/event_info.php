<?php
declare(strict_types=1);

/**
 * ข้อมูลการจัดงาน Rajabhat Expo 2027 (จากเอกสาร "นำเสนอการจัดงาน")
 * ทุกข้อความเก็บเป็นคู่ [ภาษาไทย, English] แล้วแสดงผลด้วย tr()
 * แก้ไข/เพิ่มข้อมูลที่หลังบ้าน เมนู "เกี่ยวกับงาน" (ไฟล์นี้เป็นค่าตั้งต้นและค่าสำรองเมื่อใช้ฐานข้อมูลไม่ได้)
 */

function tr(array $pair): string
{
    return t((string) ($pair[0] ?? ''), (string) ($pair[1] ?? ($pair[0] ?? '')));
}

/** ข้อความตั้งต้นเท่านั้น — ข้อมูลจริงอยู่ในตาราง about_items (อ่านด้วย event_info() ใน lib/about.php) */
function event_info_defaults(): array
{
    return [
        'overview' => [
            'title'   => ['ราชภัฏเพื่อแผ่นดิน Rajabhat Expo 2027', 'Rajabhat Expo 2027 — Rajabhat for the Land'],
            'concept' => ['องค์ความรู้และผลงาน » วัฒนธรรมที่มีชีวิต » สู่ตลาดและประชาชน', 'Knowledge & Work » Living Culture » To Markets and People'],
            'tagline' => ['Knowledge for People | Culture for a Better Tomorrow', 'Knowledge for People | Culture for a Better Tomorrow'],
            'desc'    => [
                "มหกรรมแสดงพลังของมหาวิทยาลัยราชภัฏ 38 แห่งทั่วประเทศ จัดโดยมหาวิทยาลัยราชภัฏนครราชสีมา ระหว่างวันที่ 13–16 กุมภาพันธ์ 2570 ณ จังหวัดนครราชสีมา\nเชื่อมโยง 3 พื้นที่จัดงาน ได้แก่ NRRU เซ็นทรัล โคราช และลานอนุสาวรีย์ท้าวสุรนารี ให้ผู้ร่วมงานเริ่มจากนิทรรศการที่ NRRU ต่อด้วยตลาดสร้างสรรค์ที่เซ็นทรัล และจบวันด้วยกิจกรรมวัฒนธรรมที่ลานย่าโม",
                "A showcase of Thailand's 38 Rajabhat universities, hosted by Nakhon Ratchasima Rajabhat University on 13–16 February 2027 in Nakhon Ratchasima.\nThree connected venues — NRRU, Central Korat and the Thao Suranari Monument — let visitors start at the NRRU exhibitions, continue to the creative market at Central, and end the day with cultural events at the monument square.",
            ],
            'motto'   => ['3 พื้นที่ 1 ประสบการณ์ที่คุณไม่ควรพลาด', '3 venues, 1 experience you should not miss'],
        ],

        'facts' => [
            ['value' => ['13–16', '13–16'], 'label' => ['กุมภาพันธ์ 2570', 'February 2027']],
            ['value' => ['3', '3'],         'label' => ['พื้นที่จัดงานเชื่อมโยงกัน', 'connected venues']],
            ['value' => ['38', '38'],       'label' => ['มหาวิทยาลัยราชภัฏทั่วประเทศ', 'Rajabhat universities']],
            ['value' => ['7', '7'],         'label' => ['Pavilion นิทรรศการ', 'exhibition pavilions']],
        ],

        'venues' => [
            [
                'no'       => '1',
                'name'     => ['NRRU · หอประชุมราชภัฏรังสฤษฏ์', 'NRRU · Rajabhat Rangsarit Auditorium'],
                'role'     => ['ศูนย์กลางงาน "Knowledge & Impact Hub"', 'Main venue — "Knowledge & Impact Hub"'],
                'theme'    => ['นิทรรศการ นโยบาย ความรู้ และความร่วมมือ', 'Exhibitions, policy, knowledge and partnerships'],
                'hours'    => ['09.00 – 17.00 น.', '09:00 – 17:00'],
                'summary'  => ['พิธีการ นิทรรศการ 7 Pavilion เสวนา Workshop และ Business Matching', 'Ceremonies, the 7-pavilion exhibition, forums, workshops and business matching'],
                'desc'     => ['เป็นพื้นที่หลักและสำนักงานใหญ่ของงาน เหมาะสำหรับพิธีการ เนื้อหาเชิงนโยบาย และนิทรรศการที่ต้องนำเสนออย่างครบถ้วน', 'The main venue and headquarters of the Expo, suited to ceremonies, policy content and full-scale exhibitions.'],
                'activities' => [
                    ['พิธีเปิดอย่างเป็นทางการ', 'Official opening ceremony'],
                    ['นิทรรศการเทิดพระเกียรติ', 'Royal tribute exhibition'],
                    ['นิทรรศการฉบับเต็มทั้ง 7 Pavilion', 'Full exhibition of all 7 pavilions'],
                    ['เวทีกลางสำหรับปาฐกถา เสวนา และนำเสนอผลงานเด่น', 'Main stage for keynotes, forums and featured work'],
                    ['ห้องประชุมย่อยของแต่ละ Workstream', 'Breakout rooms for each workstream'],
                    ['การประชุมอธิการบดีและเครือข่ายความร่วมมือ', 'Presidents’ meeting and partner network'],
                    ['Business Matching และการลงนามความร่วมมือ', 'Business matching and MOU signings'],
                    ['นิทรรศการดิจิทัล ฐานข้อมูลผลงาน 38 มหาวิทยาลัย', 'Digital exhibition — work database of 38 universities'],
                    ['พิธีมอบรางวัลและพิธีปิด', 'Award and closing ceremonies'],
                ],
                'note'     => ['หลักสำคัญ: NRRU ต้องเป็นจุดที่ผู้ชมเห็น "ภาพรวมผลงานราชภัฏทั้งประเทศ" ได้ครบในสถานที่เดียว', 'Key idea: NRRU is where visitors see the complete picture of Rajabhat work nationwide in one place.'],
                'tone'     => 'purple',
            ],
            [
                'no'       => '2',
                'name'     => ['เซ็นทรัล โคราช · ลานโปรโมชั่น ศูนย์การค้าเซ็นทรัล โคราช', 'Central Korat · Promotion Hall, Central Korat'],
                'role'     => ['พื้นที่ตลาดและคนรุ่นใหม่ "Creative Market & Public Engagement"', '"Creative Market & Public Engagement"'],
                'theme'    => ['ตลาดสร้างสรรค์ สินค้า นวัตกรรม และคนรุ่นใหม่', 'Creative market, products, innovation and young people'],
                'hours'    => ['11.00 – 20.00 น.', '11:00 – 20:00'],
                'summary'  => ['Creative Market | สินค้าชุมชน | อาหาร | แฟชั่น | Workshop | Live Commerce | Mini Concert', 'Creative market | community products | food | fashion | workshops | live commerce | mini concerts'],
                'desc'     => ['ทำหน้าที่นำผลงานราชภัฏไปพบผู้บริโภคจริง เน้นสิ่งที่ดูง่าย ทดลองได้ ซื้อได้ และแชร์ต่อได้', 'Brings Rajabhat work to real consumers — easy to see, try, buy and share.'],
                'activities' => [
                    ['Pop-up Showcase ผลิตภัณฑ์เด่นจาก 38 มหาวิทยาลัย', 'Pop-up showcase of products from 38 universities'],
                    ['ผลิตภัณฑ์ชุมชนที่ผ่านการคัดเลือก', 'Selected community products'],
                    ['อาหาร ขนม เครื่องดื่ม และของฝากอัตลักษณ์ท้องถิ่น', 'Local food, snacks, drinks and souvenirs'],
                    ['แฟชั่น ผ้าไทย งานคราฟต์ และผลิตภัณฑ์ Creative Heritage', 'Fashion, Thai textiles, crafts and creative-heritage products'],
                    ['Live Demonstration และ Workshop ระยะสั้น', 'Live demonstrations and short workshops'],
                    ['Pitching ผลิตภัณฑ์และนวัตกรรมพร้อมใช้', 'Pitching of ready-to-use products and innovations'],
                    ['Meet the Maker พบผู้ผลิตและนักพัฒนาชุมชน', 'Meet the Maker — producers and community developers'],
                    ['กิจกรรมนักศึกษา Creator, Influencer และ Live Commerce', 'Student creators, influencers and live commerce'],
                    ['Mini Stage สำหรับดนตรี การแสดง และแฟชั่นโชว์ขนาดย่อม', 'Mini stage for music, performances and fashion shows'],
                    ['จุดประชาสัมพันธ์และลงทะเบียนเดินทางไปชมงานหลักที่ NRRU', 'Information point and transport sign-up to the main venue at NRRU'],
                ],
                'note'     => ['Pavilion ที่นำมาจัดแสดงแบบคัดสรร: 3 พัฒนาท้องถิ่น แก้จน และผลิตภัณฑ์ชุมชน · 4 Thai Creative Heritage – Soft Power', 'Selected pavilions shown here: 3 Local development & community products · 4 Thai Creative Heritage – Soft Power'],
                'tone'     => 'orchid',
            ],
            [
                'no'       => '3',
                'name'     => ['ลานอนุสาวรีย์ท้าวสุรนารี', 'Thao Suranari Monument Square'],
                'role'     => ['หัวใจวัฒนธรรม "Living Heritage & City Celebration"', 'Cultural heart — "Living Heritage & City Celebration"'],
                'theme'    => ['การแสดงศิลปวัฒนธรรม และความภาคภูมิใจท้องถิ่น', 'Cultural performances and local pride'],
                'hours'    => ['17.00 – 21.00 น.', '17:00 – 21:00'],
                'summary'  => ['พิธีต้อนรับ / ขบวนวัฒนธรรม | การแสดงศิลปวัฒนธรรม | Thai Creative Heritage Night และกิจกรรมสำหรับประชาชน', 'Welcome ceremony and cultural parade | performances | Thai Creative Heritage Night and public activities'],
                'desc'     => ['ใช้เป็นพื้นที่เชื่อมงานกับเมืองและประชาชน โดยเน้นกิจกรรมที่มีชีวิต อัตลักษณ์ท้องถิ่น และการแสดง มากกว่านิทรรศการเชิงวิชาการ', 'Connects the Expo with the city and its people through living activities, local identity and performances rather than academic exhibits.'],
                'activities' => [
                    ['พิธีสักการะท้าวสุรนารีและพิธีต้อนรับคณะจาก 38 มหาวิทยาลัย', 'Homage to Thao Suranari and welcome ceremony for 38 universities'],
                    ['ขบวนวัฒนธรรม "38 ราชภัฏ 38 อัตลักษณ์"', 'Cultural parade "38 Rajabhat, 38 Identities"'],
                    ['การแสดงศิลปวัฒนธรรมร่วมสมัย', 'Contemporary cultural performances'],
                    ['การแสดงดนตรีพื้นบ้าน โปงลาง หมอลำ นาฏศิลป์ และการแสดงชาติพันธุ์', 'Folk music, pong lang, mor lam, Thai dance and ethnic performances'],
                    ['แฟชั่นโชว์ผ้าไทยและผ้าท้องถิ่น', 'Thai and local textile fashion show'],
                    ['การสาธิตมรดกภูมิปัญญา งานช่าง และอาหารพื้นถิ่น', 'Demonstrations of heritage crafts and local food'],
                    ['Projection Mapping หรือการเล่าเรื่องราชภัฏกับการพัฒนาท้องถิ่น (หากได้รับอนุญาต)', 'Projection mapping or storytelling on Rajabhat and local development (if permitted)'],
                    ['กิจกรรม "ค่ำคืน Thai Creative Heritage"', '"Thai Creative Heritage Night"'],
                    ['เวทีเล่าเรื่องชุมชนโดยนักศึกษาและวิศวกรสังคม', 'Community storytelling stage by students and social engineers'],
                ],
                'note'     => ['ควรควบคุมรูปแบบร้านค้า ป้าย และเสียงให้เหมาะสมกับพื้นที่สำคัญของเมือง โดยเน้นความสง่างามและเคารพสถานที่', 'Shops, signage and sound will be managed to suit this important city landmark with dignity and respect.'],
                'tone'     => 'plum',
            ],
        ],

        'flow' => [
            'title' => ['การจัดเวลาเพื่อลดกิจกรรมชนกัน', 'Timing designed to avoid overlap'],
            'desc'  => ['รูปแบบนี้ช่วยให้ผู้ร่วมงานเริ่มจากนิทรรศการที่ NRRU ต่อด้วยตลาดสร้างสรรค์ที่เซ็นทรัล และจบวันด้วยกิจกรรมวัฒนธรรมที่ลานย่าโม', 'Visitors start with the NRRU exhibitions, move on to the creative market at Central, and end the day with cultural activities at the monument square.'],
            'steps' => [
                ['NRRU', '09.00 – 17.00'],
                ['Central Korat', '11.00 – 20.00'],
                ['ลานย่าโม', '17.00 – 21.00'],
            ],
        ],

        'connect' => [
            ['icon' => 'arrow',  'title' => ['รถ Shuttle Bus', 'Shuttle bus'], 'desc' => ['วนระหว่าง NRRU – เซ็นทรัล – ลานย่าโม', 'Loops between NRRU – Central – monument square']],
            ['icon' => 'search', 'title' => ['QR Code กลาง', 'Central QR code'], 'desc' => ['สำหรับดูตารางกิจกรรมและตำแหน่งรถ', 'For the activity schedule and live bus locations']],
            ['icon' => 'star',   'title' => ['Digital Passport', 'Digital passport'], 'desc' => ['หรือสะสมตราครบ 3 พื้นที่ เพื่อรับของที่ระลึก', 'Collect stamps at all 3 venues for a souvenir']],
            ['icon' => 'photo',  'title' => ['ใช้สี โลโก้ ป้าย', 'Shared colours, logo, signs'], 'desc' => ['และระบบสื่อสารเดียวกัน', 'One communication system across venues']],
            ['icon' => 'mic',    'title' => ['ถ่ายทอดสดเวทีกลาง', 'Live stream from the main stage'], 'desc' => ['ไปยังอีกสองพื้นที่', 'To the other two venues']],
            ['icon' => 'people', 'title' => ['กำหนด Content Owner เดิม', 'Fixed content owners'], 'desc' => ['ดูแลเนื้อหาของ Pavilion ทั้งพื้นที่หลักและพื้นที่ย่อย เพื่อไม่ให้สาระซ้ำหรือคลาดเคลื่อน', 'Each pavilion’s content has one owner across venues to avoid repetition or errors']],
        ],

        'pavilions' => [
            ['ราชภัฏเทิดไท้ ราชภัฏเพื่อแผ่นดิน', 'Rajabhat Honouring the King — Rajabhat for the Land'],
            ['วิศวกรสังคม', 'Social Engineers'],
            ['พัฒนาท้องถิ่น แก้จน และผลิตภัณฑ์ชุมชน', 'Local Development, Poverty Reduction & Community Products'],
            ['Thai Creative Heritage – Soft Power', 'Thai Creative Heritage – Soft Power'],
            ['วิจัยและนวัตกรรมเพื่อพัฒนาท้องถิ่น', 'Research & Innovation for Local Development'],
            ['ผลิตและพัฒนาครู', 'Teacher Production & Development'],
            ['วิชาการและพัฒนากำลังคน', 'Academic Services & Workforce Development'],
        ],

        'hall' => [
            'dates' => ['จัดแสดงนิทรรศการ 14–16 กุมภาพันธ์ 2570', 'Exhibition open 14–16 February 2027'],
            'capacity' => [
                ['value' => ['3,500', '3,500'], 'label' => ['ที่นั่ง รูปแบบ Theater', 'seats (theatre style)']],
                ['value' => ['2,100', '2,100'], 'label' => ['ที่นั่ง รูปแบบ Classroom', 'seats (classroom style)']],
                ['value' => ['69.80 × 54.30', '69.80 × 54.30'], 'label' => ['เมตร ขนาดพื้นที่หอประชุม', 'metres — hall size']],
                ['value' => ['1,300', '1,300'], 'label' => ['ตร.ม. พื้นที่นิทรรศการรวม', 'm² total exhibition area']],
            ],
            'zones' => [
                ['name' => ['ด้านการวิจัย', 'Research'], 'size' => '17.5 × 12', 'area' => '210', 'color' => '#f08a24'],
                ['name' => ['ครูของแผ่นดิน', 'Teachers of the Land'], 'size' => '15 × 10', 'area' => '150', 'color' => '#1f6fd1'],
                ['name' => ['GLOBAL Impact (Global GEOPARK)', 'GLOBAL Impact (Global GEOPARK)'], 'size' => '10 × 6', 'area' => '60', 'color' => '#6b2fb3'],
                ['name' => ['ราชภัฏเพื่อแผ่นดิน', 'Rajabhat for the Land'], 'size' => '12 × 25', 'area' => '300', 'color' => '#0c8a3e'],
                ['name' => ['นิทรรศการเทิดพระเกียรติ', 'Royal tribute exhibition'], 'size' => '10 × 8', 'area' => '80', 'color' => '#d9a520'],
                ['name' => ['วิศวกรสังคม', 'Social Engineers'], 'size' => '13 × 20', 'area' => '260', 'color' => '#6b4226'],
                ['name' => ['โครงการเยาวชนเพื่อการพัฒนาท้องถิ่น', 'Youth projects for local development'], 'size' => '12 × 12', 'area' => '144', 'color' => '#123d8c'],
                ['name' => ['ด้านวิชาการและพัฒนากำลังคน', 'Academic & workforce development'], 'size' => '8 × 12', 'area' => '96', 'color' => '#139a94'],
            ],
            'walkways' => [
                ['ทางเดินหลักเป้าหมาย 4 ม. · ทางเดินระหว่างโซน 3 ม.', 'Main aisles 4 m · aisles between zones 3 m'],
            ],
            'booths' => [
                ['code' => 'A', 'name' => ['ด้านวิจัย', 'Research'], 'range' => 'A1–A20', 'count' => '20'],
                ['code' => 'B', 'name' => ['ด้านพัฒนาท้องถิ่น', 'Local development'], 'range' => 'B1–B9', 'count' => '9'],
                ['code' => 'C', 'name' => ['ครูของแผ่นดิน', 'Teachers of the Land'], 'range' => 'C1–C12', 'count' => '12'],
                ['code' => 'D', 'name' => ['ราชภัฏเพื่อแผ่นดิน', 'Rajabhat for the Land'], 'range' => 'D1–D12', 'count' => '12'],
                ['code' => 'E', 'name' => ['โครงการเยาวชนเพื่อการพัฒนาท้องถิ่น', 'Youth projects for local development'], 'range' => 'E1–E15', 'count' => '15'],
                ['code' => 'F', 'name' => ['วิชาการและพัฒนากำลังคน', 'Academic & workforce development'], 'range' => 'F1–F12', 'count' => '12'],
            ],
            'special' => [
                ['นิทรรศการเฉลิมพระเกียรติ (5 × 12 ม.)', 'Royal tribute exhibition (5 × 12 m)'],
                ['ด้านศิลปะและวัฒนธรรม', 'Arts & culture'],
                ['วิศวกรรมสังคม (2 จุด)', 'Social engineering (2 spots)'],
                ['พื้นที่ขนาด 6 × 3 ม. (2 จุด)', '6 × 3 m spaces (2 spots)'],
            ],
            'note' => ['ผังเสนอแนวคิด — ตรวจระยะจริง ประตู และผนังเอียงก่อนติดตั้ง', 'Concept layout — actual distances, doors and angled walls to be checked before installation'],
        ],

        'central' => [
            'parts' => [
                [
                    'title' => ['ส่วนที่ 1 · เวทีและพื้นที่แสดงนิทรรศการ', 'Part 1 · Stage and exhibition area'],
                    'area'  => ['450 ตร.ม.', '450 m²'],
                    'desc'  => ['ชั้น 1 Living Exhibition 5 มิติ · Pro2B เวทีหลัก · Pro2 พื้นที่ผู้ชม (ประมาณ 60 ที่นั่ง) · Pro2A นิทรรศการมีชีวิต 5 มิติ', 'Floor 1 Living Exhibition in 5 dimensions · Pro2B main stage · Pro2 audience area (about 60 seats) · Pro2A living exhibition'],
                    'tags'  => [
                        ['มิติเศรษฐกิจ · ผลิตภัณฑ์ชุมชน ตลาด หัตถกรรม', 'Economy · community products, markets, crafts'],
                        ['มิติสังคม · การมีส่วนร่วม เครือข่ายชุมชน', 'Society · participation, community networks'],
                        ['มิติสิ่งแวดล้อม · พืชผัก เทคโนโลยีสีเขียว ความยั่งยืน', 'Environment · crops, green technology, sustainability'],
                        ['มิติสุขภาพ · สุขภาพดี อาหารปลอดภัย', 'Health · wellbeing, safe food'],
                        ['มิติการศึกษา · ผลงานนักศึกษา การเรียนรู้', 'Education · student work, learning'],
                    ],
                    'img'   => 'assets/media/event-info/central-zone-living-exhibition.jpg',
                ],
                [
                    'title' => ['ส่วนที่ 2 · การจำหน่ายสินค้า', 'Part 2 · Product sales'],
                    'area'  => ['236 ตร.ม.', '236 m²'],
                    'desc'  => ['การจำหน่ายสินค้าผลิตภัณฑ์ที่โดดเด่น และผลิตภัณฑ์เกี่ยวกับงานคราฟ', 'Sales of outstanding products and craft products'],
                    'tags'  => [
                        ['ผลิตภัณฑ์ชุมชน', 'Community products'],
                        ['งานคราฟ งานหัตถกรรม', 'Crafts and handicrafts'],
                        ['สินค้าเกษตรแปรรูป', 'Processed agricultural products'],
                        ['สินค้า OTOP และของที่ระลึก', 'OTOP products and souvenirs'],
                        ['สร้างรายได้ให้ชุมชน', 'Income for communities'],
                    ],
                    'img'   => 'assets/media/event-info/central-zone-market.jpg',
                ],
            ],
            'entrances' => [
                ['1A ทางออก Cen’Za Market', '1A — Cen’Za Market exit'],
                ['1B ข้างร้าน Starbucks', '1B — next to Starbucks'],
                ['1C จุดจอด Super Car', '1C — Super Car parking'],
                ['1F ข้างร้าน PANDORA', '1F — next to PANDORA'],
            ],
        ],

        'monument' => [
            'spots' => [
                ['สวนสุรนารี (สวนรัก)', 'Suranari Park (Suan Rak)'],
                ['เวทีโอเปล่า', 'Opera stage'],
                ['อนุสาวรีย์ท้าวสุรนารี', 'Thao Suranari Monument'],
                ['ศาลาพิธี', 'Ceremony pavilion'],
                ['ลานตรงข้ามโรงแรมเมืองทอง', 'Square opposite Muang Thong Hotel'],
            ],
            'markets' => [
                ['ตลาดเดินเดิ่น · สวนสุรนารีหลังเวทีโอเปล่า', 'Doen Doen market · Suranari Park behind the opera stage'],
                ['ตลาดเดินเดิ่น · ตรงข้ามโรงแรมเมืองทอง', 'Doen Doen market · opposite Muang Thong Hotel'],
            ],
            'img' => 'assets/media/event-info/monument-area-map.jpg',
        ],

        'researchMap' => [
            'title'   => ['แผนที่ราชภัฏวิจัย', 'Rajabhat Research Map'],
            'tagline' => ['38 พลังปัญญา สร้างงานวิจัย สร้างคุณค่าท้องถิ่น สร้างอนาคตไทย · หนึ่งพื้นที่ หลายมิติการเปลี่ยนแปลง', '38 universities creating research, local value and Thailand’s future · one area, many dimensions of change'],
            'themes'  => [
                ['name' => ['เกษตรมั่งคั่ง', 'Prosperous Agriculture'], 'keys' => ['พันธุ์ข้าว · เกษตรแม่นยำ · แปรรูป · มาตรฐาน · ตลาด', 'Rice varieties · precision farming · processing · standards · markets'], 'result' => ['รายได้เพิ่ม ต้นทุนลด อาหารมั่นคง', 'Higher income, lower costs, food security']],
                ['name' => ['ชุมชนสร้างสรรค์', 'Creative Communities'], 'keys' => ['สินค้า GI · ภูมิปัญญา · แบรนด์ · ท่องเที่ยวชุมชน', 'GI products · local wisdom · branding · community tourism'], 'result' => ['เกิดธุรกิจและงาน สืบสานอัตลักษณ์', 'New businesses and jobs, identity preserved']],
                ['name' => ['สุขภาวะทั่วถึง', 'Wellbeing for All'], 'keys' => ['โภชนาการ · ป้องกันโรค · ฟื้นฟู · ระบบดูแลชุมชน', 'Nutrition · prevention · rehabilitation · community care'], 'result' => ['พึ่งตนเองได้ ลดภาระผู้ดูแล', 'Self-reliance, less burden on carers']],
                ['name' => ['เรียนรู้สร้างอนาคต', 'Learning for the Future'], 'keys' => ['พัฒนาครู · ทักษะอาชีพ · ดิจิทัล · ผู้ประกอบการรุ่นใหม่', 'Teacher development · vocational skills · digital · young entrepreneurs'], 'result' => ['เพิ่มสมรรถนะ สร้างโอกาสอาชีพ', 'Stronger skills, career opportunities']],
                ['name' => ['ท้องถิ่นยั่งยืน', 'Sustainable Localities'], 'keys' => ['ดิน น้ำ ป่า · พลังงานสะอาด · หมุนเวียนทรัพยากร · รับมือภัยพิบัติ', 'Soil, water, forest · clean energy · circular resources · disaster resilience'], 'result' => ['ลดมลพิษ ฟื้นฟูระบบนิเวศ รับมือความเสี่ยง', 'Less pollution, restored ecosystems, risk resilience']],
            ],
            'example' => [
                'title' => ['ตัวอย่างการเชื่อมโยง: ชุมชนข้าวมูลค่าสูง', 'Example: a high-value rice community'],
                'steps' => [
                    ['ผลิตข้าว', 'Rice production'],
                    ['แปรรูปและสร้างแบรนด์', 'Processing and branding'],
                    ['อาหารผู้สูงอายุ', 'Food for older people'],
                    ['เยาวชนผู้ประกอบการ', 'Young entrepreneurs'],
                    ['ใช้ประโยชน์วัสดุเหลือใช้', 'Using by-products'],
                ],
            ],
        ],

        'teachers' => [
            'title' => ['ราชภัฏเพื่อแผ่นดิน ด้านครูของแผ่นดิน', 'Rajabhat for the Land — Teachers of the Land'],
            'desc'  => ['ตามข้อเสนอที่ได้จากการประชุมสภาคณบดีคณะครุศาสตร์มหาวิทยาลัยราชภัฏ', 'Based on proposals from the Council of Deans of Rajabhat Faculties of Education'],
            'items' => [
                ['title' => ['นิทรรศการครูของแผ่นดิน', 'Teachers of the Land exhibition'], 'desc' => ['นำเสนอผลงานครูของแผ่นดินเนื่องในโอกาสพระเกียรติในหลวง ร.9 และ ร.10 ในรูปแบบนิทรรศการมีชีวิต ด้วยสื่อ LED สื่อวีดิทัศน์ หรือ E-book ทั้งภาพรวมและของแต่ละมหาวิทยาลัยในแต่ละภูมิภาค', 'Showcasing Teachers of the Land in honour of King Rama IX and King Rama X as a living exhibition with LED, video or e-books, both overall and by university and region']],
                ['title' => ['การเสวนาทางวิชาการ', 'Academic forum'], 'desc' => ['ประเด็นสัมพันธ์กับ 3 หน่วยงานหลัก ได้แก่ สพฐ. สอศ. และกระทรวงศึกษาธิการ เพื่อแลกเปลี่ยนและเสนอแนะแนวทางขับเคลื่อนนโยบายและพัฒนาการศึกษา', 'Topics linked to OBEC, OVEC and the Ministry of Education, exchanging ideas on education policy and development']],
                ['title' => ['การนำเสนอผลงานวิจัยหรือนวัตกรรมทางการศึกษา', 'Educational research & innovation presentations'], 'desc' => ['จัดเป็นการประชุมวิชาการระดับชาติ คัดเลือกผลงานที่นำเสนอเข้าสารสารในเครือข่ายของสภาคณบดี ร่วมกับภาคีเครือข่ายเพื่อใช้ประโยชน์เชิงวิชาการและการปฏิบัติจริง', 'A national academic conference; selected papers are published in the deans’ council journal network and applied with partners']],
                ['title' => ['การมอบรางวัลเชิดชูเกียรติครู', 'Teacher honour awards'], 'desc' => ['ยกย่องเชิดชูเกียรติครู อาจารย์ และผู้บริหารที่มีผลงานโดดเด่นและสร้างคุณประโยชน์ให้กับวงการศึกษาของประเทศหรือท้องถิ่น', 'Honouring teachers, lecturers and administrators with outstanding contributions to national or local education']],
            ],
        ],

        'extras' => [
            ['date' => ['14 ก.พ. 2570', '14 Feb 2027'], 'time' => ['', ''], 'title' => ['การประชุมคณะกรรมการสภามหาวิทยาลัยราชภัฏแห่งประเทศไทย', 'Meeting of the Council of Rajabhat University Councils of Thailand'], 'place' => ['ห้องประชุมสุวัจน์ ลิปตพัลลภ 3 ชั้น 8 อาคารยุพราชเบญจมงคล (อาคาร 31) มหาวิทยาลัยราชภัฏนครราชสีมา', 'Suwat Liptapanlop 3 Meeting Room, 8th floor, Yupparaj Benjamongkol Building (Building 31), NRRU']],
            ['date' => ['14 ก.พ. 2570', '14 Feb 2027'], 'time' => ['', ''], 'title' => ['วันราชภัฏ', 'Rajabhat Day'], 'place' => ['สนามกีฬามหาวิทยาลัยราชภัฏนครราชสีมา', 'NRRU Stadium']],
            ['date' => ['14 ก.พ. 2570', '14 Feb 2027'], 'time' => ['', ''], 'title' => ['ราตรีวิจิตรภูษา ราชภัฏเพื่อแผ่นดิน · Rajabhat Silk & Soul Gala 2027', 'Rajabhat Silk & Soul Gala 2027'], 'place' => ['แฟชั่นโชว์ผ้าไทยและเครื่องแต่งกายสะท้อนอัตลักษณ์แต่ละพื้นที่จากทั่วประเทศ โดยบุคคลกิตติมศักดิ์ VIP ผู้แทนมหาวิทยาลัยราชภัฏ 38 แห่ง ดาวและเดือนมหาวิทยาลัย', 'Thai textile and regional costume fashion show by VIP guests, representatives of 38 Rajabhat universities and university ambassadors']],
            ['date' => ['15 ก.พ. 2570', '15 Feb 2027'], 'time' => ['13.00 – 16.00 น.', '13:00 – 16:00'], 'title' => ['การประชุมอธิการบดีมหาวิทยาลัยราชภัฏแห่งประเทศไทย', 'Meeting of Rajabhat University Presidents of Thailand'], 'place' => ['ห้องประชุมสุวัจน์ ลิปตพัลลภ 3 ชั้น 8 อาคารยุพราชเบญจมงคล (อาคาร 31) มหาวิทยาลัยราชภัฏนครราชสีมา', 'Suwat Liptapanlop 3 Meeting Room, 8th floor, Yupparaj Benjamongkol Building (Building 31), NRRU']],
            ['date' => ['ช่วงงาน', 'During the Expo'], 'time' => ['', ''], 'title' => ['RUNEX 2027 · The 2nd Rajabhat University Network Exchange 2027', 'RUNEX 2027 · The 2nd Rajabhat University Network Exchange 2027'], 'place' => ['กิจกรรมแลกเปลี่ยนเครือข่ายมหาวิทยาลัยราชภัฏ ครั้งที่ 2', 'The second Rajabhat university network exchange']],
        ],

        'images' => [
            'overview'   => 'assets/media/event-info/overview-3-venues.jpg',
            'floorPlan'  => 'assets/media/event-info/nrru-floor-plan.jpg',
            'boothPlan'  => 'assets/media/event-info/nrru-booth-layout.jpg',
        ],
    ];
}
