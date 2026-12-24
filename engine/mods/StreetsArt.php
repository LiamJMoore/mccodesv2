<?php
declare(strict_types=1);

/**
 * The drawings for the streets and the chase: a stretch of road 960 by 320 with the pavement at 262, in the light of
 * the hour. street_scene() puts it together from a district's buildings, what stands in the road, and the player,
 * who is always the one in the tan coat.
 */
const MCC_STREET_W = 960;
const MCC_STREET_ROAD = 262;
/** What rare weather looks like from the pavement: 'as' in MCC_WEATHER_RARE, kept here because art.php draws a street without the rest of the game. */
const MCC_STREET_FALLS = ['blackfog' => 'fog', 'redrain' => 'rain', 'whiteout' => 'snow', 'fisthail' => 'storm', 'glassstorm' => 'rain', 'fishrain' => 'rain', 'goldwind' => 'fog'];

/**
 * What stands over the roofs of each city: a tall thing, drawn about its foot at 0,0 and rising to about 250, in one colour. A city without
 * one has only roofs. The words for these streets are in engine/streets/city-*.php.
 */
const MCC_STREET_FAR = [
    1 => 'M-34 0v-176h10l24-46 24 46h10V0zM-3-246h6v30h-6zM-88 0v-110h44V0zM44 0v-134h40V0z',                                                            // the terminus, with its clock tower
    2 => 'M-60 0l22-190h10L-6 0h-9l-7-60h-24l-6 60zM-44-196h150v9H-44zM-44-196l30-36 8 5-26 31zM88-187h3v84h-3zM76-103h27v22H76zM-100-187h60v9h-60z',     // a crane
    3 => 'M-20 0v-190l20-52 20 52V0zM-84 0v-120h12v-10h10v10h12v-10h10v10h12v-10h10V0zM24 0v-150l16-34 16 34V0zM62 0v-96h60V0z',                          // four houses, four towers
    4 => 'M-80 0l6-214h20l6 214zM-26 0l6-240h20l6 240zM28 0l6-196h20l6 196zM-84-222q-20-14-4-26 16 6 34-2 12 10 0 22zM60-204q20-16 44-10 18-10 26 4-20 14-44 10z',      // stacks, smoking
    5 => 'M-150 0q90-120 150-130T150 0zM-54-118h108v-54h-108zM-60-172L0-208l60 36zM-3-240h6v34h-6zM-40-164h8v44h-8zM-16-164h8v44h-8zM8-164h8v44H8zM32-164h8v44h-8z',   // the big house on its hill
    6 => 'M0-244a92 92 0 100 184 92 92 0 000-184zm0 10a82 82 0 110 164 82 82 0 010-164zM-3-236h6v168h-6zM-84-155h168v6H-84zM-62-216l4-4 122 128-4 4zM58-220l4 4L-60-88l-4-4zM-46 0L-4-152h8L46 0h-9L0-128-37 0z',   // the wheel
    7 => 'M-24 0l10-186h28L24 0zM-20-196h40v10h-40zM-12-222h24v26h-24zM-16-224L0-244l16 20zM16-216l140-26v44zM-70 0q30-34 70-34T70 0z',                   // the light, lit
    8 => 'M-16 0v-168L0-250l16 82V0zM-66 0v-120l12-52 12 52V0zM42 0v-134l12-50 12 50V0zM-42-60h84V0h-84zM80 0v-84q24-30 48 0V0z',                          // spires, and a dome
    9 => 'M-58 0L-8-190h16L58 0H46L22-92h-44L-46 0zM0-246a34 34 0 100 68 34 34 0 000-68zm0 9a25 25 0 110 50 25 25 0 010-50zM-2-238h4v52h-4zM-26-214h52v4h-52zM70 0q50-92 90-92T240 0z',   // the winding wheel, and the tip
    10 => 'M-300 0L-170-150-130-110 0-248 84-150 124-182 300 0zM-240-196L240-124v3L-240-193zM60-150h22v18H60zM70-160h2v12h-2z',                            // the mountain, and the wire
    11 => 'M-84 0v-110H84V0zM-56-118a56 60 0 01112 0zM-10-178h20v22h-20zM-2-246h4v70h-4zM2-246l40 11-40 11zM-100 0v-72h12V0zM88 0v-72h12V0z',              // the dome, with its flag
    12 => 'M-190 0l-24-46H200L172 0zM-90-46v-44H70v44zM-40-90v-44h64v44zM-14-134v-70h22v70zM-4-250h4v50h-4zM-34-226h64v4h-64zM-150-60l-40-8v-7l44 5v-10h40v34h-44zM130-60l40-8v-7l-44 5v-10H92v34h38z',      // a grey ship
    13 => 'M-240 0v-96h20v-14h18v14h20v-14h18v14h20v-14h18v14H-30v-104h8v-14h12v14h20v-14h12v14h8V-96H156v-14h18v14h20v-14h18v14h20V0zM-3-250h6v40h-6zM3-250l30 9-30 9z',    // the wall and the gate
    14 => 'M-3 0v-236h6V0zM-24-240h48v10h-48zM-24-230h14v22h-14zM10-230h14v22H10zM-150 0v-118h84V0zM80 0v-150h70V0zM-150-124h84v4h-84z',                      // signals, for no train
];

/** What people carry, in the right hand of somebody drawn by street_person(). */
const MCC_STREET_PROPS = [
    'mop' => "<path d='M17-100l3 0 3 92h-3z' fill='#8A6A48'/><path d='M12-10h18l5 10H9z' fill='#C9CDD2'/>",
    'key' => "<g fill='none' stroke='#D9B45A' stroke-width='3'><circle cx='19' cy='-40' r='6'/><path d='M19-34v18M19-22h6M19-17h5'/></g>",
    'net' => "<path d='M10-54h34l6 50H16z' fill='#0003' stroke='#A99B7C' stroke-width='1.500'/><path d='M12-42h34M13-30h35M14-18h35M20-54l7 50M30-54l8 50M43-54L20-4M31-54L15-20' stroke='#A99B7C' stroke-width='1.200'/>",
    'tally' => "<path d='M8-60h20v26H8z' fill='#DACDB0'/><path d='M11-55v7M14-55v7M17-55v7M20-55v7M10-48l12-7M11-44h13v2H11z' stroke='#4A3520' stroke-width='1.200'/>",
    'tray' => "<path d='M-22-50h44v8h-44z' fill='#6B4A2C'/><path d='M-17-60h6v10h-6zM-4-60h6v10h-6zM9-60h6v10H9z' fill='#B23A2E'/><path d='M-9-70l-13 20M9-70l13 20' stroke='#2B2018' stroke-width='2'/>",
    'chair' => "<path d='M16-50h3V0h-3zM16-24h24v4H16zM36-22h4V0h-4zM16-50h9v4h-9zM16-40h7v3h-7z' fill='#8A6A48'/>",
    'lantern' => "<path d='M22-64h2v16h-2z' fill='#8B9096'/><path d='M16-48h14v18H16z' fill='#FFE08A'/><path d='M14-50h18v3H14zM14-30h18v3H14zM22-47h2v17h-2z' fill='#4A4036'/>",
    'shawl' => "<path d='M-9-72H9l12 30-12 2L0-56l-9 16-12-2z' fill='#C39A56'/>",
    'watch' => "<path d='M8-62q14 8 10 20' fill='none' stroke='#D9B45A' stroke-width='1.500'/><circle cx='18' cy='-36' r='7' fill='#D9B45A'/><circle cx='18' cy='-36' r='5' fill='#F2EFE6'/><path d='M18-40v4h3' fill='none' stroke='#111' stroke-width='1.200'/>",
    'boots' => "<path d='M14-52h7v15h8v5H14z' fill='#4A3520'/><path d='M22-48h7v15h8v5H22z' fill='#6B4A2C'/>",
    'braid' => "<path d='M-9-72h4l3 40h-4zM9-72H5L2-32h4z' fill='#D9B45A'/><path d='M12-44h16v3H12z' fill='#D9B45A'/>",
    'dogs' => "<path d='M12-50L30-24M12-50L50-20' stroke='#B23A2E' stroke-width='1.500'/><path d='M20-22h20l6-8 5 3-3 9-4 2V0h-4v-10H28V0h-4v-12z' fill='#DDD8CC'/><path d='M46-18h14l5-6 4 2-3 8-3 2v12h-3v-8h-8v8h-3z' fill='#8A6A48'/>",
    'shears' => "<path d='M10-52l26-24 2 3-23 25zM12-46l30-14 1 3-28 15z' fill='#C9CDD2'/><circle cx='9' cy='-47' r='5' fill='none' stroke='#B23A2E' stroke-width='3'/>",
    'pearls' => "<path d='M-8-70Q0-52 8-70' fill='none' stroke='#F2EFE6' stroke-width='3' stroke-dasharray='.5 3.500' stroke-linecap='round'/><path d='M12-46h16v13H12z' fill='#D9B45A'/><path d='M15-46q5-9 10 0' fill='none' stroke='#D9B45A' stroke-width='2'/>",
    'book' => "<path d='M9-58h20v26H9z' fill='#8C3B34'/><path d='M12-55h14v2H12zM12-51h9v2h-9z' fill='#E4E0D4'/><path d='M27-56h2v22h-2z' fill='#F2EFE6'/>",
    'bulb' => "<circle cx='20' cy='-58' r='15' fill='#FFE08A' opacity='.25'/><circle cx='20' cy='-58' r='8' fill='#FFE08A'/><path d='M16-51h8v7h-8z' fill='#8B9096'/>",
    'baton' => "<path d='M12-54l24-26 2 1-23 28z' fill='#F2EFE6'/><path d='M-20-54l12-8 2 18-12 6z' fill='#1C1A20'/>",
    'harpoon' => "<path d='M16-118h4V0h-4z' fill='#8A6A48'/><path d='M18-138l7 20h-14z' fill='#C9CDD2'/><path d='M20-100l14 5-14 5z' fill='#B23A2E'/>",
    'post' => "<path d='M-7-70L18-38l2-2-23-31z' fill='#4A3520'/><path d='M10-44h26v20H10z' fill='#6B4A2C'/><path d='M14-50h12l3 6H12z' fill='#F2EFE6'/><path d='M10-44l13 10 13-10' fill='none' stroke='#2B2018' stroke-width='1.500'/>",
    'quill' => "<path d='M8-54h18v24H8z' fill='#F2EFE6'/><path d='M11-49h11v1.500H11zM11-45h11v1.500H11zM11-41h8v1.500h-8z' fill='#5A5F65'/><path d='M22-44q4-22 18-30-2 20-16 31z' fill='#C9CDD2'/>",
    'oar' => "<path d='M17-120h4V-8h-4zM12-124h14v30q-7 6-14 0z' fill='#C39A56'/><path d='M12-116h14v8H12z' fill='#24364F'/>",
    'horn' => "<path d='M2-60q14 8 14 22 0 12-12 12-14 0-14-14v-20h6v20q0 8 8 8 6 0 6-7 0-9-10-15z' fill='#D9B45A'/><path d='M-20-78q14 2 28-6l-9 24h-7z' fill='#E8CC7A'/>",
    'purse' => "<path d='M11-46q9-8 17 0 5 16-8 17-14-1-9-17z' fill='#8A6A2E'/><path d='M12-49h15v4H12z' fill='#2B2018'/><path d='M34-34h9v3h-9zM36-29h9v3h-9z' fill='#D9B45A'/>",
    'ferret' => "<path d='M-14-72q-4-8 6-9l18 7q12 4 10 22-1 10-6 14 2-16-3-22l-18-6q-4 0-7-6z' fill='#C9B48A'/><path d='M-14-72q-4-8 6-9l1 6z' fill='#6B4A2C'/><circle cx='-11' cy='-77' r='1.300' fill='#111'/>",
    'rope' => "<g fill='none' stroke='#C39A56' stroke-width='3'><ellipse cx='0' cy='-54' rx='16' ry='7' transform='rotate(52 0 -54)'/><ellipse cx='1' cy='-52' rx='17' ry='8' transform='rotate(52 1 -52)'/></g><path d='M20-84l3-1 4 76-3 1z' fill='#7B5A36'/><path d='M12-84q12-8 22 2l-1 3q-10-6-20-1z' fill='#8A979E'/>",
    'flowers' => "<path d='M12-34l8-20 8 20z' fill='#E4E0D4'/><circle cx='14' cy='-57' r='5' fill='#F2EFE6'/><circle cx='22' cy='-61' r='5' fill='#E4C04E'/><circle cx='28' cy='-54' r='5' fill='#F2EFE6'/>",
    'hats' => "<path d='M11-94h22v3H11zM15-102h14v9H15zM12-106h22v3H12zM16-115h13v10H16zM10-118h22v3H10zM14-127h14v10H14z' fill='#5B4A5E'/><path d='M15-94h14v2H15zM16-106h13v2H16zM14-118h14v2H14z' fill='#D9B45A'/><path d='M12-68l8-24 3 1-7 25z' fill='#7F3A44'/>",
    'paper' => "<path d='M-20-70h19v30h-19zM1-70h19v30H1z' fill='#DDD8CC'/><path d='M-17-66H-4v3h-13zM4-66h13v3H4zM-17-60h5v2h-5zM-17-46H-4v2h-13zM4-46h13v2H4z' fill='#5A5F65'/><circle cx='-9' cy='-55' r='3' fill='#141216'/><circle cx='9' cy='-55' r='3' fill='#141216'/>",
    'glove' => "<path d='M14-56l3-9 3 1-1 7 5-8 3 1-3 9 5-6 3 2-6 12-3 11h-9z' fill='#F2EFE6'/><path d='M14-40h10v4H14z' fill='#B23A2E'/>",
    'rake' => "<path d='M18-108h3V-6h-3z' fill='#8A6A48'/><path d='M8-8h24v3H8zM8-6h2v6H8zM13-6h2v6h-2zM19-6h2v6h-2zM25-6h2v6h-2zM30-6h2v6h-2z' fill='#8B9096'/>",
    'teapot' => "<path d='M11-50h18q4 14-2 18H13q-6-4-2-18z' fill='#8B9096'/><path d='M28-46l10-6 2 2-9 12zM15-54h10v3H15z' fill='#8B9096'/><path d='M36-58q5-6 0-12M41-60q5-6 0-12' fill='none' stroke='#C9CDD2' stroke-width='1.500'/>",
    'candle' => "<path d='M17-58h4v22h-4zM11-36h16v4H11zM13-62h12v4H13z' fill='#C9CDD2'/><path d='M17-76h4v14h-4z' fill='#F2EFE6'/><path d='M19-88q6 7 0 12-6-5 0-12z' fill='#FFC658'/><path d='M-5-72H5L0-60z' fill='#E4E0D4'/>",
    'snuff' => "<path d='M-5-72H5L0-60z' fill='#B23A2E'/><path d='M11-44h14v8H11z' fill='#3F7B8A'/><path d='M11-46h14v3H11z' fill='#D9B45A'/><path d='M15-56l3 3M21-59v4M27-56l-3 3' stroke='#C9CDD2' stroke-width='1.500'/>",
    'sash' => "<path d='M-9-72h6l19 38-3 6h-4z' fill='#B23A2E'/><path d='M7-52h6v6H7z' fill='#D9B45A'/><path d='M-14-62l-14-12 2-3 15 10z' fill='#2E3F5C'/>",
    'rabbit' => "<path d='M-9-72L-24-26-9-30zM9-72L24-26 9-30z' fill='#5A2E6B'/><path d='M12-50h20v16H12zM8-52h28v4H8z' fill='#0C0C0F'/><path d='M18-52q-2-9 4-9l-2-10 4 0 1 9 3-9 3 1-3 10q4 2 2 8z' fill='#F2EFE6'/>",
    'flag' => "<path d='M16-112h3v72h-3z' fill='#8A6A48'/><path d='M19-110h28v18H19z' fill='#3F7B4A'/><path d='M19-104h28v6H19z' fill='#F2EFE6'/><path d='M-5-72H5L0-60z' fill='#E4E0D4'/>",
    'gavel' => "<path d='M12-52l16-20 3 2-16 21z' fill='#8A6A48'/><path d='M22-84l18 13-6 8-18-13z' fill='#6B4A2C'/><path d='M-5-72H5L0-60z' fill='#C9CDD2'/>",
    'toast' => "<path d='M10-46h26v16H10z' fill='#8B9096'/><path d='M14-60q5-4 9 0v14h-9zM25-66q5-4 9 0v14h-9z' fill='#C39A56'/><path d='M12-28h4v5h-4zM30-28h4v5h-4z' fill='#2B2018'/>",
    'chalk' => "<path d='M-9-70l-13 46 12 4zM9-70l13 46-12 4z' fill='#16141A'/><path d='M8-56h22v28H8z' fill='#F2EFE6'/><path d='M11-52h15v1.500H11zM11-48h15v1.500H11zM11-44h15v1.500H11zM11-40h15v1.500H11zM11-36h9v1.500h-9z' fill='#5A5F65'/><path d='M9-28h20l4 24-5-3-4 4-5-4-5 3z' fill='#DDD8CC'/>",
    'climb' => "<path d='M-9-70l-20 28 14 8zM9-70l20 28-14 8z' fill='#3A2F52'/><path d='M22-40h14v5l6 3v4H22z' fill='#8C3B34'/>",
    'mask' => "<path d='M-9-70l-13 46 12 4zM9-70l13 46-12 4z' fill='#4A1F2A'/><path d='M9-62q9-4 18 0 0 18-9 20-9-2-9-20z' fill='#F2EFE6'/><path d='M12-56h4v2h-4zM20-56h4v2h-4zM13-46q5-5 10 0' stroke='#111' stroke-width='1.500' fill='none'/>",
    'train' => "<path d='M-9-70l-13 46 12 4zM9-70l13 46-12 4z' fill='#2A3A40'/><path d='M8-52h36v5l-6 3 6 3v5l-6 3 6 3v4H8z' fill='#F2EFE6'/><path d='M12-48h12v1.500H12zM12-44h16v1.500H12zM12-40h10v1.500H12zM12-36h16v1.500H12zM12-32h12v1.500H12z' fill='#5A5F65'/><path d='M-13-86l10 3-1 2-10-3zM13-86l-10 3 1 2 10-3z' fill='#E4C04E'/>",
    'pipe' => "<path d='M-9-72L0-56l9-16h-5l-4 8-4-8z' fill='#E4E0D4'/><path d='M0-58v14' stroke='#D9B45A' stroke-width='1.500'/><path d='M-3-45h12v4H4q-3 4-6 0z' fill='#C9CDD2'/><path d='M10-46h16v3H10z' fill='#24364F'/>",
    'lamps' => "<path d='M-9-72L0-56l9-16h-5l-4 8-4-8z' fill='#E4E0D4'/><circle cx='22' cy='-38' r='20' fill='#FFE08A' opacity='.2'/><path d='M16-48h12v16H16zM-28-48h12v16h-12z' fill='#FFE08A'/><path d='M14-50h16v3H14zM14-32h16v3H14zM-30-50h16v3h-16zM-30-32h16v3h-16z' fill='#8B9096'/>",
    'late' => "<path d='M-9-72L0-56l9-16h-5l-4 8-4-8z' fill='#E4E0D4'/><path d='M8-40q16-10 26 0l4 12q-14 8-30 2z' fill='#DDD8CC'/><path d='M8-42q4-3 6 0l-2 14H8z' fill='#8A6A48'/>",
    'bag' => "<path d='M-6-72H6l-2 10h-8z' fill='#23222A'/><path d='M12-44h24v18H12z' fill='#2B2018'/><path d='M18-50h12v6h-3v-3h-6v3h-3z' fill='#2B2018'/><path d='M22-41h4v4h4v4h-4v4h-4v-4h-4v-4h4z' fill='#F2EFE6'/>",
    'letter' => "<path d='M10-50h24v15H10z' fill='#F2EFE6'/><path d='M10-50l12 9 12-9' fill='none' stroke='#8A6A48' stroke-width='1.800'/>",
    'buttons' => "<path d='M-5-68h2v2h-2zM3-68h2v2H3zM-5-60h2v2h-2zM3-60h2v2H3zM-5-52h2v2h-2zM3-52h2v2H3zM-5-44h2v2h-2zM3-44h2v2H3z' fill='#D9B45A'/><path d='M8-50h28v3H8z' fill='#C9CDD2'/><path d='M14-57h14v7H14z' fill='#F2EFE6'/>",
    'chips' => "<ellipse cx='20' cy='-42' rx='10' ry='4' fill='#7A2E2B'/><ellipse cx='20' cy='-47' rx='10' ry='4' fill='#B23A2E'/><ellipse cx='20' cy='-52' rx='10' ry='4' fill='#F2EFE6'/><ellipse cx='20' cy='-52' rx='5' ry='2' fill='#B23A2E'/>",
    'bottle' => "<path d='M14-60h8v8q7 4 7 12v18H7v-18q0-8 7-12z' fill='#5C8C74'/><path d='M13-42h10v14H13z' fill='#F2EFE6'/><path d='M15-66h6v7h-6z' fill='#C39A56'/>",
    'bucket' => "<path d='M10-34h24l-4 26H14z' fill='#8B9096'/><path d='M12-34q10-20 20 0' fill='none' stroke='#C9CDD2' stroke-width='2'/><path d='M12-34h20v4H12z' fill='#9DC4D4'/>",
    'number' => "<path d='M-8-62H8v12H-8z' fill='#141216'/><path d='M-4-60h2v8h-2zM3-60h2v8H3z' fill='#F2EFE6'/>",
];
/** The faces who are neither a sailor nor a goat: [coat, hat, what they carry, size]. The rest are drawn by street_figure(). */
const MCC_STREET_FACES = [
    1 => ['olwen' => ['#4F6B72', 'bun', 'mop'], 'tuppy' => ['#7A5A36', 'cap', 'letter', .66]],
    2 => ['bond' => ['#5E5A48', 'none', 'key', .94], 'knots' => ['#3F4A5C', 'bun', 'net', .92], 'tally' => ['#6B5A34', 'hair', 'tally'], 'stamp' => ['#4A4450', 'trilby', 'tray']],
    3 => ['crest' => ['#23222A', 'topper', 'candle'], 'snuff' => ['#6B4238', 'topper', 'snuff', .95], 'faker' => ['#6E5130', 'scarf', 'chair'], 'guide' => ['#4B5A44', 'cap', 'lantern']],
    4 => ['hen' => ['#5A3E52', 'hair', 'shawl', 1.05], 'clock' => ['#33363E', 'topper', 'watch'], 'lodger' => ['#6A6458', 'none', 'boots'], 'inventor' => ['#7A5A44', 'none', 'toast']],
    5 => ['gate' => ['#2F4A3E', 'topper', 'braid'], 'dogs' => ['#8A6A48', 'hair', 'dogs'], 'hedge' => ['#5F6B42', 'cap', 'shears', .95], 'widow' => ['#4E3A5E', 'bun', 'pearls'], 'page' => ['#8C2F2A', 'peak', 'buttons', .72]],
    6 => ['system' => ['#6B6E4A', 'none', 'book'], 'bulb' => ['#3F6B5A', 'scarf', 'bulb'], 'double' => ['#2E3F5C', 'topper', 'sash'], 'magic' => ['#1A181C', 'topper', 'rabbit'], 'chips' => ['#5B6E3E', 'cap', 'chips', .62]],
    7 => ['lamp' => ['#24364F', 'tar', 'lamps', 1.05], 'bottle' => ['#3F6B8A', 'none', 'bottle', .66], 'choir' => ['#23242B', 'scarf', 'baton', 1.04], 'whale' => ['#54697A', 'cap', 'harpoon', 1.12], 'post' => ['#A85A34', 'hair', 'post']],
    8 => ['don' => ['#23202A', 'mortar', 'chalk'], 'climber' => ['#4A3A6B', 'hair', 'climb'], 'essay' => ['#5B4A3A', 'none', 'quill'], 'rower' => ['#C9CDD2', 'hair', 'oar', .8]],
    9 => ['band' => ['#2E3A66', 'peak', 'horn'], 'wages' => ['#2A2A30', 'topper', 'purse', .96], 'ferret' => ['#6A5A3E', 'cap', 'ferret']],
    10 => ['guide' => ['#7A4A34', 'cap', 'rope', 1.05], 'quack' => ['#DDD8CC', 'topper', 'bag'], 'sledge' => ['#B25A3E', 'scarf', 'bucket', .7]],
    11 => ['clerk' => ['#4A4E5A', 'none', 'flowers'], 'queue' => ['#7F3A44', 'hair', 'hats'], 'spy' => ['#8A7A5C', 'trilby', 'paper'], 'envoy' => ['#4A4450', 'topper', 'flag']],
    12 => ['bosun' => ['#1C2A40', 'tar', 'pipe', 1.04], 'stow' => ['#2E4A6B', 'tar', 'late'], 'letters' => ['#4A5F7A', 'bun', 'quill']],
    13 => ['auction' => ['#3A2F3E', 'topper', 'gavel'], 'poet' => ['#3A2A34', 'none', 'mask'], 'glove' => ['#1F1D24', 'bun', 'glove'], 'sweep' => ['#7A6A4A', 'none', 'rake', .95]],
    14 => ['timetable' => ['#3A4A50', 'none', 'train'], 'urn' => ['#6E7A72', 'bun', 'teapot'], 'tester' => ['#D8D8D2', 'none', 'number']],
];

/** One of a city's own faces, standing like anybody else in street_figure(). */
function street_face(int $city, string $face, string $figure): string
{
    $f = in_array($figure, ['man', 'woman', 'topper', 'gown', 'kid', 'sailor', 'nurse', 'sledge'], true) ? MCC_STREET_FACES[$city][$face] ?? null : null;      // not when they are part of a crowd, or up a ladder
    return $f === null ? street_figure($figure) : street_person($f[0], $f[1], MCC_STREET_PROPS[$f[2]], (float)($f[3] ?? 1));
}

/**
 * Somebody standing with their feet at 0,0, about 100 high. $hat: trilby, cap, helmet, scarf, topper, peak, mortar, tar, lamp, nurse, bear, bun,
 * hair or none.
 */
function street_person(string $coat, string $hat = 'trilby', string $arm = '', float $size = 1.0): string
{
    $head = ['trilby' => "<path d='M-13-86h26v3h-26zM-8-96h16l1 10H-9z' fill='#1A181C'/>", 'cap' => "<path d='M-9-91q9-9 18 0v4H-9zM5-89h11v3H5z' fill='#3A3530'/>", 'helmet' => "<path d='M-10-86q0-16 10-18 10 2 10 18zM-12-86h24v3h-24z' fill='#16202E'/><path d='M-2-97h4v5h-4z' fill='#C9CDD2'/>",
        'scarf' => "<path d='M-10-80q-1-15 10-15t10 15l-3 7H-7z' fill='#8C3B34'/>", 'topper' => "<path d='M-13-86h26v3h-26zM-8-106H8v20H-8z' fill='#131114'/>", 'peak' => "<path d='M-10-87q-2-10 10-10t10 10zM-10-87h22v3h-22z' fill='#1C2430'/><path d='M-3-93h6v4h-6z' fill='#D9B45A'/>", 'mortar' => "<path d='M-9-88h18v6H-9zM-16-92L0-98l16 6L0-86z' fill='#131114'/><path d='M12-92h2v12h-2z' fill='#D9B45A'/>",
        'tar' => "<path d='M-10-88h20v5h-20z' fill='#1C2A40'/><path d='M-11-94q11-7 22 0v6h-22z' fill='#E4E0D4'/>", 'lamp' => "<path d='M-10-86q0-12 10-12t10 12zM-12-86h24v3h-24z' fill='#4A4036'/><path d='M-3-95h7v6h-7z' fill='#FFE08A'/>",
        'nurse' => "<path d='M-9-86q0-9 9-9t9 9z' fill='#2B1D16'/><path d='M-9-94h18l3 8h-24z' fill='#EFEBE0'/><path d='M-1-92h2v5h-2zM-2-91h5v2h-5z' fill='#B23A2E'/>", 'bear' => "<path d='M-12-84v-20q0-14 12-14t12 14v20z' fill='#141216'/>",
        'bun' => "<path d='M-9-82q-1-13 9-13t9 13z' fill='#B9B2A4'/><circle cy='-97' r='5' fill='#B9B2A4'/>",
        'hair' => "<path d='M-9-80q-3-15 9-15t9 15l3 8h-5l-2-9h-10l-2 9h-5z' fill='#2B1D16'/>", 'none' => "<path d='M-8-86q0-8 8-8t8 8z' fill='#2B1D16'/>"][$hat];
    $legs = in_array($hat, ['scarf', 'hair', 'bun'], true) ? "<path class='legs' d='M-6-28h4v28h-7v-3h3zM3-28h4v25h3V0H3z' fill='#C79A78'/>" : "<path class='legs' d='M-9-34h8l-1 34h-9v-3h3zM1-34h8l-1 31h3v3H2z' fill='#17161A'/>";
    return "<g transform='scale({$size})'>{$legs}<path d='M-9-72h18l7 44h-32z' fill='{$coat}'/><path d='M-1-70h2v40h-2z' fill='#0006'/><circle cy='-81' r='8.500' fill='#D2A682'/>{$head}{$arm}</g>";
}

/** What stands in the road: a figure from the encounters, or something out of a chase. Its feet are at 0,0. */
function street_figure(string $what): string
{
    $box = "<path d='M-30-44h60V0h-60z' fill='#7B5A36'/><path d='M-30-44h60v5h-60zM-30-5h60v5h-60zM-30-44h5V0h-5zM25-44h5V0h-5zM-25-9l46-31 4 4-46 31z' fill='#5A4026'/>";
    return match ($what) {
        'man' => street_person('#5B6470'), 'woman' => street_person('#7F3A44', 'scarf'), 'cop' => street_person('#24364F', 'helmet', "<path d='M14-62l12 22-4 3-13-20z' fill='#24364F'/>"),
        'pair' => "<g transform='translate(-20)'>" . street_person('#4D5A4C') . "</g><g transform='translate(20)'>" . street_person('#6A4B3A', 'cap') . '</g>',
        'kid' => street_person('#4F6B7A', 'cap', '', 0.68),
        'crowd' => implode('', array_map(fn (int $i): string => "<g transform='translate(" . (-78 + $i * 31) . ' ' . (-4 * ($i % 2)) . ")'>" . street_person(['#5B6470', '#7F3A44', '#4D5A4C', '#6A4B3A', '#3F4658', '#75603C'][$i], ['trilby', 'scarf', 'cap', 'topper', 'hair', 'trilby'][$i], '', 0.9 + 0.05 * ($i % 3)) . '</g>', range(0, 5))),
        'car' => "<path d='M-70-20q2-16 18-17l18-20h46l16 20h24q12 2 13 20v8H-70z' fill='#54303A'/><path d='M-28-53h16v15h-29zM-7-53h15l12 15H-7z' fill='#9DB4BC'/><circle cx='-42' cy='-9' r='12' fill='#111'/><circle cx='-42' cy='-9' r='5' fill='#8A857B'/><circle cx='38' cy='-9' r='12' fill='#111'/><circle cx='38' cy='-9' r='5' fill='#8A857B'/><path d='M62-30h6v7h-6z' fill='#F2D98A'/>",
        'dog' => "<path d='M-26-34h34l6-12 6 5h9v8l-13 5-2 6V0h-6v-15h-20V0h-6v-18l-7-16-6-6 3-3z' fill='#8A6A48'/><circle cx='18' cy='-38' r='1.600' fill='#111'/>",
        'cat' => "<path d='M-8 0q-6-22 4-28l-2-14 6 5h5l5-5v14q12 8 9 28z' fill='#23222A'/><path d='M18-2q14-2 12-18' stroke='#23222A' stroke-width='5' fill='none' stroke-linecap='round'/><path d='M-1-34h3v3h-3zM6-34h3v3H6z' fill='#F2C14E'/>",
        'crate' => $box . "<g transform='translate(-44) scale(.7)'>{$box}</g>",
        'door' => "<path d='M-34-112h68V0h-68z' fill='#2A2A30'/><path d='M-26-104h52V0h-52z' fill='#6B3A30'/><path d='M-20-98h40v36h-40z' fill='#F2C14E'/><path d='M-2-98h4v36h-4zM16-48h5v8h-5z' fill='#2A2A30'/>",
        'bag' => "<path d='M-26-30h52l4 30h-60z' fill='#6B4A2C'/><path d='M-10-30v-10h20v10h-5v-5H-5v5z' fill='#3D2917'/><path d='M-4-20h8v7h-8z' fill='#D9B45A'/>",
        'boat' => "<path d='M-86-24H86L66 6H-66z' fill='#5E3A2E'/><path d='M-40-24v-26h50v26z' fill='#8B7F6B'/><path d='M-32-44h12v10h-12zM-10-44H2v10h-12z' fill='#F2D98A'/><path d='M26-24v-66h4v66zM30-88l30 22H30z' fill='#A89C86'/>",
        'cart' => "<path d='M-46-46h84v26h-84z' fill='#6E5130'/><path d='M-50-88h92l6 16h-104z' fill='#8C3B34'/><path d='M-32-88h18l-2 16h-18zM4-88h18l4 16H4z' fill='#DACDB0'/><path d='M-44-72h3v26h-3zM34-72h3v26h-3zM38-40h24v4H38z' fill='#4A3520'/><path d='M-36-50a8 8 0 0116 0zM-18-50a8 8 0 0116 0zM0-50a8 8 0 0116 0z' fill='#C97A2B'/><circle cx='-22' cy='-12' r='12' fill='none' stroke='#2B2018' stroke-width='4'/><circle cx='22' cy='-12' r='12' fill='none' stroke='#2B2018' stroke-width='4'/>",
        'window' => "<g transform='translate(0 -84)'><path d='M-34-52h68v72h-68z' fill='#2A2A30'/><path d='M-28-46h56v60h-56z' fill='#F2C14E'/><path d='M-2-46h4v60h-4zM-28-18h56v4h-56z' fill='#2A2A30'/><path d='M8 14v-22a9 9 0 0118 0v22z' fill='#3A2A22'/><path d='M-40 18h80v7h-80z' fill='#55515A'/></g>",
        'lamp' => "<path d='M-3 0v-150h6V0zM-9-4H9v4H-9zM-12-150h24l-4-18H-8z' fill='#1A1A1E'/><path d='M-8-150H8l-3-14H-5z' fill='#FFE08A'/>",
        'tram' => "<path d='M-110-104h220v88h-220z' fill='#7A3A2E'/><path d='M-110-104h220v10h-220zM-110-40h220v6h-220z' fill='#D9C69A'/><path d='M-98-86h34v38h-34zM-56-86h34v38h-34zM-14-86h34v38h-34zM28-86h34v38H28zM70-86h30v38H70z' fill='#F2D98A'/><path d='M-90-16h40v12h-40zM50-16h40v12H50zM-2-104v-34h4v34z' fill='#17161A'/>",
        'rail' => "<path d='M-90-78h180v60h-180z' fill='#2C2A2E'/><path d='M-82-70h52v44h-52zM-20-70h52v44h-52zM42-70h40v44H42z' fill='#5A4334'/><path d='M-96-18h192v5h-192z' fill='#111'/><circle cx='-60' cy='-8' r='8' fill='#8A857B'/><circle cx='0' cy='-8' r='8' fill='#8A857B'/><circle cx='60' cy='-8' r='8' fill='#8A857B'/><path d='M-120-70h12V0h-12zM-120-58H-8v8h-112z' fill='#D9D2C0'/><path d='M-100-58h18v8h-18zM-64-58h18v8h-18z' fill='#B23A2E'/>",
        'junction' => "<path d='M-3 0v-122h6V0z' fill='#1A1A1E'/><path d='M-13-166h26v54h-26z' fill='#26262B'/><circle cy='-156' r='7' fill='#E0533D'/><circle cy='-139' r='7' fill='#4A3A1E'/><circle cy='-122' r='7' fill='#1E3A2A'/>",
        'bridge' => "<path d='M-60 0v-150h24V0zM60 0v-150H36V0z' fill='#3A3C44'/><path d='M-64-156h32v8h-32zM32-156h32v8H32z' fill='#55585F'/><path d='M-36-6L20-70l6 6-52 58z' fill='#8A7A5C'/>",
        'hill' => "<path d='M-150 0L150 0 150-70z' fill='#2E2B33'/><path d='M60-24h8v-50h26v-14H60z' fill='#D9D2C0'/><path d='M72-84l18 3-14 6z' fill='#B23A2E'/>",
        'alley' => "<path d='M-36 0l4-46h34l4 46z' fill='#6B7076'/><path d='M-36-52h42v7h-42z' fill='#8B9096'/><path d='M16 0l3-38h28l3 38z' fill='#5A5F65'/><path d='M14-20l40 8-4 7-40-8z' fill='#8B9096'/>",
        // those who are only in one city: engine/streets/city-*.php
        'conductor' => street_person('#24364F', 'peak', "<path d='M10-60h12v14H10z' fill='#6B4A2C'/><path d='M-8-70l20 12-1 2-20-12z' fill='#6B4A2C'/>"), 'porter' => street_person('#4A3A52', 'peak', "<path d='M12-34h30V-8H12z' fill='#7A5A36'/><path d='M22-34v-6h10v6h-3v-3h-4v3z' fill='#3D2917'/><path d='M12-24h30v3H12z' fill='#D9B45A'/>"),
        'board' => street_person('#5B5148', 'trilby', "<path d='M-19-70h38v50h-38z' fill='#DACDB0'/><path d='M-14-64h28v3h-28zM-10-57h20v3h-20zM-14-47h28v3h-28zM-14-40h28v3h-28zM-8-33h16v3H-8z' fill='#4A3520'/>"),
        'gull' => "<path d='M-22-20h44V0h-44z' fill='#6E5130'/><path d='M-22-13h44v2h-44z' fill='#4A3520'/><path d='M-24-44q16-8 26-6 2-16 14-17 10 0 11 10l-6 4q0 22-16 24-14 1-29-15z' fill='#E8E6DE'/><path d='M-28-43q18-3 28 8-12 6-22-1z' fill='#7E8790'/><path d='M26-59l12 3-12 4z' fill='#E0A83A'/><circle cx='19' cy='-60' r='1.8' fill='#111'/><path d='M-3-30h2v10h-2zM6-30h2v10H6z' fill='#E0A83A'/>",
        'topper' => street_person('#23222A', 'topper', "<path d='M16-62h3v62h-3z' fill='#6B4A2C'/><path d='M13-66h9v5h-9z' fill='#C9CDD2'/><path d='M-5-72H5L0-58z' fill='#E4E0D4'/>"),
        'ghost' => "<g opacity='.82'><path d='M-15 0l3-62q0-36 12-36t12 36l5 62-8-5-6 5-5-5-6 5z' fill='#C9D2D6'/><circle cy='-82' r='8' fill='#E8ECEC'/><path d='M-9-78q-3-18 9-18t9 18l4 14H9l-2-14H-7l-2 14h-4z' fill='#8A979E'/></g>",
        'miner' => street_person('#4A4036', 'lamp', "<path d='M14-78l3-1 8 62-3 1z' fill='#7B5A36'/><path d='M4-82q14-6 26 4l-2 3q-12-7-23-3z' fill='#8A979E'/>"), 'gown' => street_person('#1F1D24', 'mortar', "<path d='M-10-70l-12 50 10 4zM10-70l12 50-10 4z' fill='#16141A'/><path d='M8-52h14v18H8z' fill='#8C3B34'/>"),
        'hedge' => "<path d='M-44 0v-38q4-14 26-12 6-6 8-18-10-6-6-20 6-12 20-8 12 5 10 22-3 14-8 22 26-2 36 12 6 10 2 42z' fill='#3E5A34'/><path d='M-20-90l-14 6 15 5z' fill='#5C7C48'/><path d='M-34-30q14-8 24 0M0-28q14-8 26 2M-12-14q12-7 24 0' stroke='#5C7C48' stroke-width='4' fill='none'/><path d='M44 0h5v-70h-5zM58 0h5v-70h-5zM46-14h15v4H46zM46-32h15v4H46zM46-50h15v4H46z' fill='#7B5A36'/>",
        'ladder' => "<path d='M-22 0l18-150h5L-17 0zM22 0L4-150h-5L17 0zM-18-26h36v4h-36zM-15-52h30v4h-30zM-12-78h24v4h-24zM-9-104H9v4H-9z' fill='#8A6A48'/><g transform='translate(2 -52)'>" . street_person('#3F6B5A', 'scarf', '', 0.9) . '</g>',
        'sailor' => street_person('#24364F', 'tar', "<path d='M-9-72L0-56l9-16h-5l-4 8-4-8z' fill='#E4E0D4'/>"), 'nurse' => street_person('#DDD8CC', 'nurse', "<path d='M-6-66H6v34H-6z' fill='#F2EFE6'/><path d='M12-56h16v18H12z' fill='#6B4A2C'/>"),
        'bicycle' => "<g fill='none' stroke='#C9CDD2' stroke-width='3'><circle cx='-30' cy='-20' r='19'/><circle cx='32' cy='-20' r='19'/><path d='M-30-20l14-26h38l10 26M-16-46L0-20l22-26M-30-20H0M-20-54h12M22-46l-3-12h12'/></g><path d='M24-66h20v14H24z' fill='#7B5A36'/>",
        'cage' => street_person('#5B4A5E', 'scarf') . "<path d='M20-58q14-22 28 0v36H20z' fill='#0004' stroke='#D9B45A' stroke-width='2'/><path d='M27-66v44M34-70v48M41-66v44M33-78h2v8h-2z' stroke='#D9B45A' stroke-width='1.5'/><path d='M28-34q2-10 9-8l5 3-5 2q-2 7-9 3z' fill='#F2D14E'/>",
        'tub' => "<path d='M-40-44h80l-9 36h-62z' fill='#5A5F65'/><path d='M-40-44h80v6h-80z' fill='#8B9096'/><path d='M-32-44q8-14 18-8 8-12 20-2 14-6 24 10z' fill='#1A181C'/><circle cx='-20' cy='-6' r='7' fill='#2B2018'/><circle cx='20' cy='-6' r='7' fill='#2B2018'/><path d='M-1-150h2v98h-2zM-60-1H60v3H-60z' fill='#8A857B'/>",
        'chair' => "<circle cx='-8' cy='-18' r='18' fill='none' stroke='#8B9096' stroke-width='3'/><path d='M-8-36v36M-26-18h36' stroke='#8B9096' stroke-width='1.5'/><circle cx='26' cy='-7' r='7' fill='none' stroke='#8B9096' stroke-width='3'/><path d='M-30-74l6-2 8 40h38v14h-44z' fill='#6B4A2C'/><path d='M-14-62h16l8 26h16v14H-12z' fill='#6E3A4E'/><circle cx='-6' cy='-70' r='8' fill='#D2A682'/><path d='M-16-74q10-14 22-2l-2 2z' fill='#E4E0D4'/><path d='M14-62l3-1 8 44h-3z' fill='#2B2018'/>",
        'sledge' => "<path d='M-50-4h88q12 0 14-14h4q-1 18-18 18h-88z' fill='#C9CDD2'/><path d='M-46-20h84v5h-84zM-38-15h4v11h-4zM20-15h4v11h-4z' fill='#7B5A36'/><g transform='translate(-14 -18) scale(.7)'>" . street_person('#8C3B34', 'cap') . '</g>',
        'goat' => "<path d='M-34-44q22-8 46-2l10-18 13 3 10 12-14 6-5 14-4 8v17h-6v-14h-28V0h-6v-16l-4 16h-6l2-24z' fill='#DDD8CC'/><path d='M22-62q-14-10-16-24 12 6 20 22zM29-62q-8-14-6-26 10 10 11 26z' fill='#6B5A42'/><path d='M38-46l1 12-6-9z' fill='#B9AE98'/><circle cx='32' cy='-55' r='1.700' fill='#111'/>",
        'guard' => "<path d='M-40-126L-14-150 12-126V0h-52z' fill='#2A2A30'/><path d='M-33-120h38V0h-38z' fill='#0C0C0F'/><path d='M-40-126h6V0h-6zM6-126h6V0H6z' fill='#B23A2E'/><g transform='translate(-14)'>" . street_person('#8C2F2A', 'bear', "<path d='M12-104h2V0h-2z' fill='#4A3520'/>") . '</g>',
        'mine' => "<path d='M-20-64l4 8M0-72v9M20-64l-4 8M-36-46l9 3M36-46l-9 3M-40-26h10M40-26H30' stroke='#8A857B' stroke-width='6' stroke-linecap='round'/><circle cy='-28' r='30' fill='#1D1F26'/><path d='M-24-42q10-14 26-13-18 5-24 20z' fill='#4A4E5A'/><path d='M-60 0h120v3H-60z' fill='#8A7A5C'/>",
        'parrot' => "<path d='M-26-52h52v5h-52zM-20-47h5V0h-5zM15-47h5V0h-5z' fill='#6E5130'/><path d='M-8-52q-10-26 4-38 14-8 18 8 2 18-6 30l2 26h-8l-2-26z' fill='#3F7B4A'/><path d='M-6-72q8 4 6 20-10-2-8-18z' fill='#B23A2E'/><path d='M12-84q8 1 6 9l-7-3z' fill='#E4C04E'/><circle cx='6' cy='-83' r='2' fill='#111'/><path d='M-10-92q12-16 24 0z' fill='#1C2A40'/><path d='M-10-93h24v2h-24z' fill='#D9B45A'/>",
        'sword' => street_person('#2E3F5C', 'none', "<path d='M12-52l40-30 1 2-39 32z' fill='#DDE3E8'/><path d='M8-54l8 10 3-2-8-10z' fill='#D9B45A'/><path d='M-9-72H9L0-60z' fill='#E4E0D4'/>"),
        'roofs' => "<path d='M-90 0v-46h50v-24h26v24h64V0z' fill='#3A2F30'/><path d='M-36-96h18v26h-18zM22-74h14v28H22z' fill='#6E4438'/><path d='M-40-100h26v6h-26zM18-78h22v6H18z' fill='#8A5A4A'/>",
        default => '',
    };
}

/** The buildings of a district, along the whole of the road. */
function street_buildings(string $district, array $sky, int $seed): string
{
    if (in_array($district, ['old', 'square', 'fields', 'power'], true)) {
        return street_beyond($district, $sky, $seed);
    }
    $r = art_random($seed * 131 + crc32($district) % 9973);
    [, , , $far, $near, $lamp, $lit] = $sky;
    $o = $win = '';
    $base = MCC_STREET_ROAD;
    $windows = function (int $x, int $y, int $w, int $h, int $sx, int $sy, int $ww, int $wh) use (&$win, $r, $lit): void {
        for ($wy = $y; $wy + $wh <= $h; $wy += $sy) {
            for ($wx = $x; $wx + $ww <= $w; $wx += $sx) {
                $win .= $r(1, 100) <= $lit ? "M{$wx} {$wy}h{$ww}v{$wh}h-{$ww}z" : '';
            }
        }
    };
    $front = ['docks' => '#26262C', 'downtown' => '#24252C', 'market' => '#2C2528', 'strip' => '#251F2B', 'yard' => '#2B2A2C', 'back' => '#2A2324'][$district] ?? '#26262C';
    for ($x = -10; $x < MCC_STREET_W;) {
        [$w, $h] = match ($district) {
            'docks' => [$r(150, 230), $r(82, 116)], 'downtown' => [$r(74, 120), $r(170, 246)], 'market' => [$r(84, 124), $r(112, 150)],
            'strip' => [$r(110, 170), $r(120, 180)], 'yard' => [$r(210, 300), $r(92, 108)], default => [$r(90, 130), $r(150, 205)] };
        $y = $base - $h;
        $shade = ['#0000', '#0002', '#0003'][$r(0, 2)];
        $o .= "<path d='M{$x} {$y}h{$w}v{$h}h-{$w}z' fill='{$front}'/><path d='M{$x} {$y}h{$w}v{$h}h-{$w}z' fill='{$shade}'/><path d='M{$x} {$y}h{$w}v4h-{$w}z' fill='#0004'/>";
        $m = $x + intdiv($w, 2);
        if ($district === 'docks') {
            $o .= "<path d='M" . ($m - 24) . ' ' . ($base - 58) . "h48v58h-48z' fill='#17161A'/><path d='M{$x} {$y}l{$m} 0' stroke='none'/><path d='M" . ($x + 8) . " {$y}L{$m} " . ($y - 24) . 'L' . ($x + $w - 8) . " {$y}z' fill='{$front}'/>";
            $windows($x + 14, $y + 16, $m - 30, $y + 34, 22, 40, 12, 14);
            $windows($m + 34, $y + 16, $x + $w - 10, $y + 34, 22, 40, 12, 14);
        } elseif ($district === 'market') {
            [$a, $b] = [['#8C3B34', '#DACDB0'], ['#3F6B5A', '#DACDB0'], ['#B7842F', '#4A3520']][$r(0, 2)];
            $o .= "<path d='M" . ($x + 6) . ' ' . ($base - 60) . 'h' . ($w - 12) . "l8 22h-" . ($w + 4) . "z' fill='{$a}'/>";
            for ($s = $x + 14; $s < $x + $w - 18; $s += 24) {
                $o .= "<path d='M{$s} " . ($base - 60) . 'h11v22h-12z\' fill=\'' . $b . "'/>";
            }
            $o .= "<path d='M" . ($x + 10) . ' ' . ($base - 38) . 'h' . ($w - 20) . "v38h-" . ($w - 20) . "z' fill='#171317'/><path d='M" . ($x + 14) . ' ' . ($base - 18) . 'h' . ($w - 28) . "v18h-" . ($w - 28) . "z' fill='#5B4227'/>";
            for ($s = $x + 20; $s < $x + $w - 20; $s += 13) {
                $o .= "<circle cx='{$s}' cy='" . ($base - 20) . "' r='6' fill='" . ['#C97A2B', '#8FA04A', '#B5483B'][$r(0, 2)] . "'/>";
            }
            $windows($x + 14, $y + 14, $x + $w - 10, $base - 66, 26, 32, 12, 18);
        } elseif ($district === 'strip') {
            $c = ['#E0533D', '#F2C14E', '#4FA3A0', '#D9709A'][$r(0, 3)];
            $sy = $y + $r(18, 34);
            $o .= "<path d='M" . ($x + 14) . " {$sy}h" . ($w - 28) . "v34h-" . ($w - 28) . "z' fill='#120F16' stroke='{$c}' stroke-width='3'/><path class='bulbs' d='M" . ($x + 26) . ' ' . ($sy + 17) . 'h' . ($w - 52) . "' stroke='{$c}' stroke-width='7' stroke-dasharray='" . ['14 6', '4 8', '22 5 6 5'][$r(0, 2)] . "'/>";
            $o .= "<path d='M" . ($m - 17) . ' ' . ($base - 52) . "h34v52h-34z' fill='{$c}' opacity='.85'/><path d='M" . ($m - 11) . ' ' . ($base - 46) . "h22v46h-22z' fill='#120F16'/><path d='M" . ($m - 30) . ' ' . ($base - 60) . "h60v8h-60z' fill='#120F16'/>";
            $windows($x + 14, $sy + 46, $x + $w - 10, $base - 62, 24, 28, 12, 16);
        } elseif ($district === 'yard') {
            for ($s = $x + 6; $s < $x + $w; $s += 14) {
                $o .= "<path d='M{$s} " . ($y - 9) . "l5 9 5-9' stroke='#55525A' stroke-width='2' fill='none'/>";
            }
            for ($by = $y + 14; $by < $base; $by += 16) {
                $o .= "<path d='M{$x} {$by}h{$w}' stroke='#0003' stroke-width='2'/>";
            }
            $o .= "<path d='M" . ($x - 14) . ' ' . ($y - 50) . 'h44v' . ($h + 50) . "h-44z' fill='#201F23'/><path d='M" . ($x - 20) . ' ' . ($y - 60) . "h56v12h-56z' fill='#17161A'/>";
            $win .= 'M' . ($x - 6) . ' ' . ($y - 42) . 'h28v16h-28z';
        } else {
            $o .= "<path d='M" . ($m - 13) . ' ' . ($base - 44) . "h26v44h-26z' fill='#141216'/>";
            $windows($x + 12, $y + 14, $x + $w - 10, $base - 54, $district === 'downtown' ? 18 : 26, $district === 'downtown' ? 22 : 34, $district === 'downtown' ? 9 : 13, $district === 'downtown' ? 12 : 19);
            if ($district === 'back') {
                for ($fy = $y + 40; $fy < $base - 60; $fy += 34) {                    // the fire escape
                    $o .= "<path d='M" . ($x + 10) . " {$fy}h44M" . ($x + 12) . " {$fy}v-9h40v9M" . ($x + 18) . " {$fy}l28 34' stroke='#4A444A' stroke-width='2.5' fill='none'/>";
                }
            } elseif ($r(0, 2) === 0) {
                $o .= "<path d='M" . ($m - 3) . ' ' . ($y - 30) . "h4v30h-4zM" . ($x + 16) . ' ' . ($y - 14) . 'h' . ($w - 32) . 'v14h-' . ($w - 32) . "z' fill='{$near}'/>";
            }
        }
        $x += $w + ($district === 'yard' ? 0 : $r(2, 12));
    }
    $more = match ($district) {
        'docks' => "<path d='M700 178V30h8v148zM640 34h190v7H640zM704 32l90-20 4 6-90 20zM652 41v46h3V41zM640 87h28v18h-28z' fill='{$far}'/><path d='M120 176V60h6v116zM60 62h150v5H60z' fill='{$far}'/>",
        'back' => "<path d='M300 118q90 26 190 0' stroke='#55515A' stroke-width='2' fill='none'/><path d='M330 124l22 4-2 26-22-4zM374 130h24v30h-24zM420 130l20-3 3 24-20 4z' fill='#B9AE98'/>", default => '' };
    return $more . $o . "<path d='{$win}' fill='{$lamp}' opacity='.9'/>";
}

/** What is between you and the street: rain, snow, banks of fog. It stands still, as the rest of the drawing does. */
function street_weather(string $weather, int $wide): string
{
    $as = MCC_STREET_FALLS[$weather] ?? $weather;
    $r = art_random(crc32($weather) % 9973);
    $d = '';
    if ($as === 'rain' || $as === 'storm') {
        for ($i = 0; $i < ($as === 'storm' ? 130 : 80); $i++) {
            $d .= 'M' . $r(0, $wide) . ' ' . $r(-10, 300) . 'l-6 22';
        }
        return "<path d='{$d}' stroke='" . ($weather === 'redrain' ? '#D0584A' : '#DCE8F2') . "' stroke-width='1.500' stroke-linecap='round' opacity='.4'/><path d='M60 312h150M380 306h90M640 314h200' stroke='#DCE8F2' stroke-width='3' stroke-linecap='round' opacity='.22'/>";
    }
    if ($as === 'snow') {
        for ($i = 0; $i < ($weather === 'whiteout' ? 260 : 110); $i++) {
            $d .= 'M' . $r(0, $wide) . ' ' . $r(0, 316) . 'h.1';
        }
        return "<path d='M0 262h{$wide}v7H0zM0 310h{$wide}v10H0z' fill='#EEF2F6' opacity='.75'/><path d='{$d}' stroke='#fff' stroke-width='4' stroke-linecap='round' opacity='.7'/>";
    }
    if ($as === 'fog') {
        $c = art_sky('dusk', $weather)[1];
        for ($i = 0; $i < 6; $i++) {
            $d .= "<rect x='" . $r(-260, 500) . "' y='" . $r(90, 270) . "' width='" . $r(420, 900) . "' height='44' rx='22'/>";
        }
        return "<g fill='" . art_mix($c, '#C8C8C0', 45) . "' opacity='.2'>{$d}</g>";
    }
    return '';
}

/** The four parts of a city nobody walks for work: Old Town, Courthouse Square, the Fields, and where the wires come in. Drawn for explore.php. */
function street_beyond(string $district, array $sky, int $seed): string
{
    $r = art_random($seed * 137 + crc32($district) % 9973);
    [, , , $far, $near, $lamp, $lit] = $sky;
    $base = MCC_STREET_ROAD;
    $o = $win = '';
    $pane = function (int $x, int $y, int $w, int $h) use (&$win, $r, $lit): void {
        $win .= $r(1, 100) <= $lit + 12 ? "M{$x} {$y}h{$w}v{$h}h-{$w}z" : '';
    };
    if ($district === 'old') {                               // gables leaning on each other, and a church over them
        $o = "<path d='M610 {$base}V84l34-74 34 74v" . ($base - 84) . "zM678 {$base}V150h120l24 40v" . ($base - 190) . "zM642 0h4v14h-4zM636 4h16v4h-16z' fill='{$far}'/>";
        $win = 'M636 104q8-14 16 0v26h-16z';
        for ($x = -8; $x < MCC_STREET_W; $x += $w + $r(0, 3)) {
            [$w, $h, $up] = [$r(66, 104), $r(92, 142), $r(34, 58)];
            [$y, $m] = [$base - $h, $x + intdiv($w, 2)];
            $wall = ['#33292A', '#2C2A2E', '#382E28', '#2A2D2C'][$r(0, 3)];
            $o .= "<path d='M" . ($x - 5) . " {$y}L{$m} " . ($y - $up) . 'L' . ($x + $w + 5) . " {$y}z' fill='#1B181B'/><path d='M{$x} {$y}h{$w}v{$h}h-{$w}z' fill='{$wall}'/><path d='M{$x} " . ($y + 44) . "h{$w}M{$m} {$y}v44M{$x} {$y}l" . intdiv($w, 2) . " 44M" . ($x + $w) . " {$y}L{$m} " . ($y + 44) . "' stroke='#17141699' stroke-width='4' fill='none'/>"
                . "<path d='M" . ($m - 12) . " {$base}v-38q12-16 24 0v38z' fill='#131115'/><path d='M" . ($x + $w - 20) . ' ' . ($y - $up + 4) . "h11v26h-11z' fill='#1B181B'/>";
            $pane($x + 12, $y + 56, 15, 20);
            $pane($x + $w - 28, $y + 56, 15, 20);
            $pane($m - 6, $y - 22, 12, 14);
        }
    } elseif ($district === 'square') {                      // the courthouse, its steps, and offices to either side
        for ($x = -10; $x < MCC_STREET_W; $x += $w + 6) {
            [$w, $h] = [$r(96, 140), $r(112, 168)];
            $o .= "<path d='M{$x} " . ($base - $h) . "h{$w}v{$h}h-{$w}z' fill='#26272C'/><path d='M" . ($x - 4) . ' ' . ($base - $h) . 'h' . ($w + 8) . "v7h-" . ($w + 8) . "z' fill='#1A1B1F'/>";
            for ($y = $base - $h + 20; $y < $base - 40; $y += 34) {
                for ($wx = $x + 12; $wx < $x + $w - 14; $wx += 26) {
                    $wx > 236 && $wx < 712 ? null : $pane($wx, $y, 12, 20);      // not through the courthouse
                }
            }
        }
        $stone = art_mix('#8B8472', $near, 48);
        $dark = art_mix('#3A362F', $near, 40);
        $o .= "<path d='M250 {$base}v-10h460v10zM264 252v-9h432v9zM278 243V108h404v135z' fill='{$stone}'/><path d='M262 108L480 34l218 74z' fill='{$stone}'/><path d='M306 101L480 46l174 55z' fill='{$dark}'/><path d='M290 122h380v121H290z' fill='{$dark}'/><path d='M452 160h56v83h-56z' fill='#120F12'/>";
        for ($x = 296; $x <= 648; $x += 44) {
            $o .= $x === 472 ? '' : "<path d='M{$x} 122h18v121h-18z' fill='{$stone}'/><path d='M" . ($x - 4) . " 116h26v8h-26zM" . ($x - 4) . " 236h26v7h-26z' fill='{$stone}'/>";
        }
        $o .= "<circle cx='480' cy='80' r='13' fill='{$lamp}'/><path d='M480 72v8l6 4' stroke='#1A1712' stroke-width='2.5' fill='none'/>";
        $win .= 'M462 170h16v30h-16zM482 170h16v30h-16z';
    } elseif ($district === 'fields') {                      // the end of the tram line: a tent, a grandstand, trees
        $grass = art_mix('#2E4032', $near, 45);
        $o = "<path d='M0 196q160-34 330-8t330-14 300 14v80H0z' fill='{$grass}'/>";
        for ($i = 0; $i < 15; $i++) {
            [$x, $y, $c] = [$r(0, MCC_STREET_W), $r(168, 214), $r(16, 32)];
            $o .= "<path d='M" . ($x - 2) . " {$y}h5v" . ($c + 18) . "h-5z' fill='#1B1714'/><circle cx='{$x}' cy='{$y}' r='{$c}' fill='" . art_mix(['#31492F', '#3D5236', '#2A3F33'][$r(0, 2)], $near, 30) . "'/>";
        }
        $o .= "<path d='M560 {$base}v-66h250v66zM548 178l262-34 14 36-276 20z' fill='#2A272B'/><path d='M560 214h250M560 230h250M560 246h250' stroke='#6E655C' stroke-width='4'/>";
        foreach ([[190, 1.0], [330, .72]] as [$x, $z]) {
            $o .= "<g transform='translate({$x} {$base}) scale({$z})'><path d='M-108 0v-56L0-150 108-56V0z' fill='#8C3B34'/><path d='M-64 0v-88L0-150-22-66V0zM22 0v-66L0-150 64-88V0z' fill='#DACDB0'/><path d='M-20 0L0-62 20 0z' fill='#171317'/><path d='M-2-178h4v30h-4zM2-178l30 9-30 9z' fill='#F2C14E'/></g>";
        }
        $o .= "<path class='bulbs' d='M0 120Q240 176 480 116T960 124' stroke='{$lamp}' stroke-width='6' stroke-dasharray='1 25' stroke-linecap='round' fill='none'/>";
    } else {                                                 // pylons over the hill, a substation, and a hall full of machines
        foreach ([[120, 1.0], [420, .74], [640, .56]] as [$x, $z]) {
            $o .= "<path transform='translate({$x} {$base}) scale({$z})' d='M-34 0L-9-236h18L34 0M-26-74L14-150M26-74L-14-150M-34 0L24-74M34 0L-24-74M-58-150H58L9-170H-9zM-46-196H46L8-214H-8z' stroke='{$near}' stroke-width='5' fill='none' stroke-linejoin='round'/>";
        }
        $o .= "<path d='M-20 78Q90 130 178 112T376 151M-20 112Q80 150 178 112M462 151Q530 176 608 178M0 60Q60 80 74 66M166 66Q300 150 386 117' stroke='#0009' stroke-width='2.5' fill='none'/>";
        foreach ([520, 566, 612] as $x) {                    // transformers
            $o .= "<path d='M{$x} {$base}v-52h36v52z' fill='#3A4046'/><path d='M" . ($x + 6) . " 210v-20M" . ($x + 18) . " 210v-24M" . ($x + 30) . " 210v-20' stroke='#A9A08C' stroke-width='5'/><path d='M" . ($x + 7) . " 220v36M" . ($x + 14) . " 220v36M" . ($x + 21) . " 220v36M" . ($x + 28) . " 220v36' stroke='#23272B' stroke-width='3'/>";
        }
        $o .= "<path d='M690 {$base}V138h290v124z' fill='#23262C'/><path d='M684 132h300v10H684z' fill='#17191D'/><path d='M710 126h44v-16h-44zM780 126h44v-16h-44zM850 126h44v-16h-44z' fill='#2E3239'/>";
        for ($x = 706; $x < 950; $x += 30) {
            $o .= "<path d='M{$x} 156h20v90h-20z' fill='#101216'/>";
            for ($y = 162; $y < 240; $y += 9) {
                $o .= $r(0, 2) === 0 ? '' : "<path d='M" . ($x + 4) . " {$y}h" . $r(3, 11) . "v3h-11z' fill='" . ['#58C7A8', '#6FA8E0', '#F2C14E'][$r(0, 2)] . "'/>";
            }
        }
    }
    return $o . "<path d='{$win}' fill='{$lamp}' opacity='.9'/>";
}

/** The address of a district's street as a picture, with nobody in it: the cards on explore.php. */
function street_url(int $city, string $district, string $weather = ''): string
{
    return "art.php?k=street&amp;id={$city}&amp;d={$district}&amp;p=" . art_phase() . ($weather !== '' ? "&amp;x={$weather}" : '') . '&amp;v=1';
}

/** One street's own number, so that its picture and its page are the same street. */
function street_seed(int $city, string $district): int
{
    return $city * 7 + (int)array_search($district, ['docks', 'downtown', 'market', 'strip', 'yard', 'back', 'old', 'square', 'fields', 'power'], true);
}

/**
 * The whole drawing, as <svg>. $opt: 'district', 'phase', 'seed', 'figure' (standing by the player), 'walk' => true
 * while they have just set off, 'bare' => true with nobody there, 'city' for what stands over its roofs, 'face' for which of its people it is, and for a chase 'gap', 'ride' and 'set'. $says is what it shows, for a screen reader.
 */
function street_scene(string $says, array $opt): string
{
    $opt += ['city' => 0, 'face' => '', 'weather' => '', 'district' => 'downtown', 'phase' => art_phase(), 'seed' => 1, 'figure' => '', 'gap' => null, 'ride' => '', 'set' => '', 'car' => null];
    $sky = art_sky($opt['phase'], $opt['weather']);
    $road = MCC_STREET_ROAD;
    $W = MCC_STREET_W;
    $day = $opt['phase'] === 'day';
    $o = "<path d='M0 0h{$W}v320H0z' fill='{$sky[1]}'/><path d='M0 150h{$W}v120H0z' fill='{$sky[2]}' opacity='.55'/>";
    $r = art_random($opt['seed'] * 17 + 3);
    $own = isset(MCC_STREET_FAR[$opt['city']]);
    $moon = $r(560, 880);
    $o .= "<circle cx='" . ($own ? 800 + intdiv($moon - 560, 4) : $moon) . "' cy='" . $r(44, 80) . "' r='" . ($day ? 24 : 17) . "' fill='{$sky[7]}' opacity='" . round((MCC_ART_WEATHER[$opt['weather']][4] ?? 100) * 0.009, 2) . "'/>";
    $far = '';
    for ($x = 0; $x < $W; $x += $w) {
        $w = $r(44, 90);
        $h = $r(120, 200);
        $far .= "M{$x} " . ($road - $h) . "h{$w}v{$h}h-{$w}z";
    }
    if ($own) {
        $o .= "<path class='own' transform='translate(622 {$road}) scale(1.02)' d='" . MCC_STREET_FAR[$opt['city']] . "' fill='" . art_mix($sky[3], $sky[1], 12) . "' fill-rule='evenodd'/>";
    }
    $o .= "<g class='far'><path d='{$far}' fill='{$sky[3]}'/></g>";
    $houses = street_buildings($opt['district'], $sky, $opt['seed']);
    $lamps = '';
    foreach ([150, 470, 790] as $x) {
        $lamps .= ($day ? '' : "<path d='M" . ($x - 14) . " 108L" . ($x - 74) . " {$road}h148L" . ($x + 14) . " 108z' fill='#FFE08A' opacity='.09'/>") . "<g transform='translate({$x} {$road})'>" . street_figure('lamp') . '</g>';
    }
    $chase = $opt['gap'] !== null;
    $strip = "<g class='near'>{$houses}{$lamps}</g>";
    $o .= $chase ? "<g class='rolling'>{$strip}<g transform='translate({$W})'>{$strip}</g></g>" : $strip;
    $o .= "<path d='M0 {$road}h{$W}v14H0z' fill='#4A474C'/><path d='M0 " . ($road + 14) . "h{$W}v44H0z' fill='" . ($day ? '#3B3B40' : '#1D1C21') . "'/><g class='" . ($chase ? 'line' : '') . "'><path d='M0 300h1920' stroke='" . ($day ? '#8A857B' : '#5A5750') . "' stroke-width='4' stroke-dasharray='46 34'/></g>";
    if ($chase) {
        $gap = (int)$opt['gap'];
        $you = 660;
        $law = $you - 118 - $gap * 62;
        $o .= $opt['set'] !== '' ? "<g class='ahead' transform='translate(850 {$road}) scale(.9)'>" . street_figure(['market' => 'cart', 'docks' => 'crate', 'crowd' => 'crowd', 'door' => 'door'][$opt['set']] ?? $opt['set']) . '</g>' : '';
        $o .= "<g class='law' transform='translate({$law} 298)'><g class='bob'>" . ($opt['ride'] === ''
            ? "<g transform='translate(-22 -6) skewX(-9)'>" . street_person('#24364F', 'helmet') . "</g><g transform='translate(22 2) skewX(-9)'>" . street_person('#24364F', 'helmet') . '</g>'
            : "<path d='M-72-20q2-14 16-16l18-20h48l18 20h26q12 2 13 18v9H-72z' fill='#1C2A40'/><path d='M-30-52h18v15h-31zM-7-52h15l12 15H-7z' fill='#9DB4BC'/><path d='M-44-30h84v5h-84z' fill='#C9CDD2'/><path class='beacon' d='M-10-68h16v11h-16z' fill='#E0533D'/><circle cx='-42' cy='-8' r='12' fill='#0C0C0E'/><circle cx='-42' cy='-8' r='5' fill='#8A857B'/><circle cx='40' cy='-8' r='12' fill='#0C0C0E'/><circle cx='40' cy='-8' r='5' fill='#8A857B'/><path d='M66-28L150-44v36z' fill='#FFE9A8' opacity='.3'/>") . '</g></g>';
        $o .= "<g class='you' transform='translate({$you} 298)'><g class='bob'>" . ($opt['car'] !== null && $opt['ride'] === 'car' ? street_motor($opt['car']) : match ($opt['ride']) {
            '' => "<g transform='skewX(-12)'>" . street_person('#C39A56') . '</g>',
            'bike' => "<g transform='translate(-4 -14) skewX(-14) scale(.86)'>" . street_person('#C39A56') . "</g><path d='M-34-24h50l12-16 5 3-14 28h-50z' fill='#7A3A2E'/><circle cx='-30' cy='-10' r='13' fill='none' stroke='#0C0C0E' stroke-width='6'/><circle cx='34' cy='-10' r='13' fill='none' stroke='#0C0C0E' stroke-width='6'/>",
            default => "<g transform='translate(-2 -28) scale(.62)'>" . street_person('#C39A56') . "</g><path d='M-72-20q2-14 16-16h96q26 0 28 18v9H-72z' fill='" . ($opt['ride'] === 'sports' ? '#B23A2E' : '#8A6A2E') . "'/><path d='M14-36l12-18 4 2-8 16z' fill='#9DB4BC'/><circle cx='-42' cy='-8' r='12' fill='#0C0C0E'/><circle cx='-42' cy='-8' r='5' fill='#C9CDD2'/><circle cx='40' cy='-8' r='12' fill='#0C0C0E'/><circle cx='40' cy='-8' r='5' fill='#C9CDD2'/>" }) . '</g></g>';
    } else {
        $o .= $opt['figure'] !== '' && $opt['figure'] !== 'nobody' ? "<g transform='translate(548 " . (in_array($opt['figure'], ['door', 'window'], true) ? $road : 290) . ")'><g class='them'>" . street_face($opt['city'], $opt['face'], $opt['figure']) . '</g></g>' : '';
        $o .= !empty($opt['bare']) ? '' : "<g transform='translate(418 292)'><g class='you" . (empty($opt['walk']) ? '' : ' walking') . "'>" . street_person('#C39A56') . '</g></g>';
    }
    $o .= street_weather($opt['weather'], $W);
    return "<svg class='street p-{$opt['phase']}' viewBox='0 0 {$W} 320' preserveAspectRatio='xMidYMax slice' role='img' aria-label='" . e($says) . "'>{$o}</svg>";
}

/** A car out of somebody's lock-up, as it is, with its wheels on the line a street's traffic runs on. */
function street_motor(array $car): string
{
    return str_replace("<svg class='car'", "<svg class='car' x='-104' y='-74' width='200' height='79.3'", motors_car_svg($car));
}

/** What there is to do about it: one button for each way, with its odds. $odds is given a way and returns ['chance', 'cost', 'why'], and 'also' if there is more to say (HTML). */
function street_ways(array $ways, callable $odds): string
{
    $out = '';
    foreach ($ways as $k => $w) {
        $o = $odds($w);
        $sure = $w['odds'] >= 100;
        $stat = ['IQ' => 'IQ', '' => 'luck'][$w['stat']] ?? $w['stat'];
        $under = $o['why'] !== '' ? "<small class='shut'>" . e($o['why']) . '</small>'
            : "<small>" . implode(', ', array_filter([$sure ? '' : "on your {$stat}", $o['cost'] > 0 ? 'costs ' . money_formatter($o['cost']) : '', !$sure || $o['cost'] > 0 ? '' : 'nothing to it', $o['also'] ?? ''])) . '</small>';
        $out .= "<button name='way' value='{$k}'" . ($o['why'] !== '' ? ' disabled' : '') . "><span><b>" . e($w['label']) . "</b>{$under}</span><em>" . ($sure ? 'Sure' : "{$o['chance']}%") . "<i style='--v:{$o['chance']}%'></i></em></button>";
    }
    return $out;
}
