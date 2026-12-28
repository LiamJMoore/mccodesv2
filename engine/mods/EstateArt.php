<?php
declare(strict_types=1);

/**
 * The houses, drawn: every address the estate agent has, by its name, with whatever its owner has put on it to keep people
 * out. An address a game owner has added gets a house as tall as its place on the ladder.
 *
 *     estate_picture($name, $rank, $on, $phase)      $on is a row from estate_of(), or [] for a house as it is sold
 *     estate_vault_art($tier, $full)                 a vault door; $full is how full it is, 0 to 1
 */

/** A word in the name => which drawing. The first that fits is it. */
const MCC_ESTATE_KINDS = ['blackfin' => 'blackfin', 'skyline' => 'skyline', 'cliff' => 'cliff', 'palace' => 'palace', 'yacht' => 'yacht', 'chateau' => 'chateau', 'mountain' => 'mountain', 'whole tower' => 'tower', 'next door' => 'crown',
    'lantern' => 'lantern', 'shed' => 'shed', 'gasworks' => 'bedsit', 'railway' => 'railway', 'terrace' => 'terrace', 'lifeboat' => 'boat', 'town house' => 'town', 'warehouse' => 'warehouse', 'lock' => 'lock',
    'villa' => 'villa', 'chapel' => 'chapel', 'penthouse' => 'pent', 'observatory' => 'dome', 'estate' => 'manor', 'sanatorium' => 'wing', 'embassy' => 'embassy', 'cruiser' => 'cruiser', 'keep' => 'keep', 'hotel' => 'hotel'];

function estate_kind(string $name): string
{
    foreach (MCC_ESTATE_KINDS as $word => $kind) {
        if (stripos($name, $word) !== false) {
            return $kind;
        }
    }
    return '';
}

/** Windows in rows. Most are lit after dark; which ones is up to $seed. */
function estate_windows(int $seed, bool $dark, int $x, int $y, int $cols, int $rows, int $dx, int $dy, int $w, int $h, string $lit = '#F2C04A'): string
{
    $o = ['', ''];
    for ($i = 0; $i < $cols * $rows; $i++) {
        $o[$dark && ($seed * 7 + $i * 5 + intdiv($i, $cols) * 3) % 5 < 3 ? 1 : 0] .= 'M' . ($x + $i % $cols * $dx) . ' ' . ($y + intdiv($i, $cols) * $dy) . "h{$w}v{$h}h-{$w}z";
    }
    return "<path d='{$o[0]}' fill='" . ($dark ? '#12141B' : '#26303A') . "'/><path d='{$o[1]}' fill='{$lit}'/>";
}

function estate_picture(string $name, int $rank, array $on = [], string $phase = 'night', string $label = ''): string
{
    $dark = $phase !== 'day';
    [$sky, $far, $sun] = match ($phase) {
        'day' => ['#8FA3AC', '#74878F', '#F3E9C8'], 'dawn' => ['#A8806F', '#5E5560', '#F4C27A'], 'dusk' => ['#7A4F55', '#3F3A4C', '#F0A25A'], default => ['#17203A', '#101729', '#E9E3CF']
    };
    $p = fn (string $d, string $f): string => "<path d='{$d}' fill='{$f}'/>";
    $win = fn (int $x, int $y, int $c, int $r, int $dx, int $dy, int $w = 12, int $h = 17): string => estate_windows($rank + 3, $dark, $x, $y, $c, $r, $dx, $dy, $w, $h);
    $door = fn (int $x, int $w = 20, int $h = 34, string $c = '#17110E'): string => $p("M{$x} 190v-{$h}h{$w}v{$h}z", $c) . "<circle cx='" . ($x + $w - 5) . "' cy='" . (190 - intdiv($h, 2)) . "' r='1.800' fill='#E3B53A'/>";
    $r = art_random(($rank + 1) * 71);
    $o = $p('M0 0h400v220H0z', $sky) . "<circle cx='332' cy='42' r='17' fill='{$sun}'/>";
    for ($x = -8; $x < 400; $x += 34) {
        $o .= $p("M{$x} 190v-" . $r(18, 62) . 'h' . $r(24, 34) . 'V190z', $far);
    }
    $ground = '#23262A';
    $kind = estate_kind($name);
    $o .= match ($kind) {
        'lantern' => $p('M120 190V66h160v124z', '#5A3B30') . $p('M112 68l20-26h136l20 26z', '#26201F') . $win(140, 82, 4, 1, 34, 0, 16, 22) . $p('M132 128h136v62H132z', '#2A1C18') . $p('M140 134h54v40h-54zM206 134h22v56h-22z', $dark ? '#E0A53A' : '#3B4A50')
            . $p('M132 122h136v10H132z', '#8E2F2A') . "<path d='M280 92h26v10' stroke='#0E0D0F' stroke-width='4' fill='none'/><path d='M298 102h16l4 24h-24z' fill='#F2C04A'/><circle cx='306' cy='114' r='24' fill='#F2C04A' opacity='" . ($dark ? '.25' : '0') . "'/>",
        'shed', 'bedsit' => $p('M268 190V74a34 34 0 0168 0v116z', '#3C4146') . $p('M268 96h68v4h-68zM268 124h68v4h-68zM268 152h68v4h-68z', '#24282C') . $p('M108 190V74h112v116z', '#6A5240') . $p('M100 76l64-34 64 34z', '#2B2627') . $p('M190 46V28h14v24z', '#4A2D26') . $win(122, 88, 3, 2, 32, 36, 16, 22) . $door(154),
        'railway' => $p('M60 190V72h280v118z', '#5E4A3C') . $p('M54 64h292v10H54z', '#2A2523') . $win(76, 84, 9, 1, 29, 0, 15, 24) . $p('M0 126h400v12H0z', '#2B2E33') . implode('', array_map(fn (int $i): string => $p('M' . (18 + $i * 72) . ' 138h12v52h-12z', '#1D2024'), range(0, 5)))
            . $p('M40 104h150v22H40z', '#7A2F2A') . estate_windows(1, $dark, 50, 109, 6, 1, 23, 0, 15, 9) . $door(196, 18, 36),
        'terrace' => implode('', array_map(fn (int $i): string => $p('M' . (50 + $i * 100) . ' 190V84h100v106z', ['#6C4438', '#7A5142', '#63403A'][$i]) . $p('M' . (46 + $i * 100) . ' 86l54-34 54 34z', '#2A2629') . $p('M' . (126 + $i * 100) . ' 58V34h14v32z', '#4A2D26')
            . $win(64 + $i * 100, 98, 2, 1, 40, 0, 20, 26) . $win(64 + $i * 100, 144, 1, 1, 40, 0, 24, 26) . $door(112 + $i * 100, 20, 40, ['#234238', '#7A2326', '#26385E'][$i]), range(0, 2))),
        'boat' => $p('M0 172h400v48H0z', '#1D3A48') . $p('M84 118h232l-34 62H122z', '#C9C2AE') . $p('M84 118h232l-6 12H90z', '#A33A2E') . $p('M130 118V84h126v34z', '#7A5A3C') . $p('M122 86l10-14h118l14 14z', '#2A2523') . $win(142, 92, 4, 1, 28, 0, 14, 14) . $p('M226 72V44h9v28z', '#1B1B1F') . $p('M66 164h40v6H66z', '#5B3A24'),
        'town' => $p('M132 190V44h136v146z', '#7B6A58') . $p('M124 44h152v-9H124zM132 104h136v4H132z', '#A3917A') . $p('M140 35l16-14h88l16 14z', '#2B2A31') . $win(148, 56, 4, 2, 30, 26, 14, 20) . $win(148, 114, 4, 1, 30, 0, 14, 28) . $door(190, 22, 42, '#1F4A3A') . $p('M184 146h34l-17-10z', '#A3917A') . $p('M182 190h38v5h-38z', '#A3917A'),
        'warehouse' => $p('M70 190V58h260v132z', '#6A4234') . $p('M70 58l44-22v22l44-22v22l44-22v22l44-22v22l42-22v22l42-22v22z', '#39262A') . $win(86, 74, 6, 2, 41, 42, 28, 28) . $p('M178 190v-38h46v38z', '#1E1715') . $p('M320 60h26v5h-26zM340 60h3v34h-3z', '#141215') . $p('M334 94h16v14h-16z', '#8A6A42'),
        'lock' => $p('M0 176h180v44H0z', '#1D3A48') . $p('M180 96h12v94h-12zM150 104h30v8h-30z', '#1A1A1D') . $p('M212 190v-76h128v76z', '#D6CDB8') . $p('M202 116l36-38h78l36 38z', '#3A3F45') . $p('M306 86V56h15v40z', '#8E5A46') . $win(228, 130, 2, 1, 26, 0, 16, 20) . $win(316, 130, 1, 1, 0, 0, 16, 20) . $door(286, 20, 40, '#26385E'),
        'villa' => $p('M96 190v-76h208v76z', '#D8CBAE') . $p('M150 114V74h100v40z', '#CDBE9C') . $p('M86 116h228l-14-14H100zM142 76h116l-12-14h-92z', '#9A5236') . $win(110, 130, 2, 1, 28, 0, 14, 24) . $win(248, 130, 2, 1, 28, 0, 14, 24) . $win(164, 84, 3, 1, 28, 0, 14, 20) . $door(188, 24, 42, '#5B3A24') . $p('M0 164h92v26H0zM308 164h92v26h-92z', '#A89B7E') . $p('M0 160h92v5H0zM308 160h92v5h-92z', '#CDBE9C')
            . $p('M66 164c-16-30-10-56 0-72 10 16 16 42 0 72zM338 164c-16-30-10-56 0-72 10 16 16 42 0 72z', '#27402F'),
        'chapel' => $p('M140 190v-84l62-46 62 46v84z', '#73706A') . $p('M132 110l70-54 70 54-6 6-64-48-64 48z', '#33343A') . $p('M96 190V74h48v116z', '#66635E') . $p('M92 76l28-56 28 56z', '#2B2C32') . $p('M118 22V8h4v14zM113 11h14v3h-14z', '#CFCAC0') . "<circle cx='202' cy='106' r='15' fill='" . ($dark ? '#B4646A' : '#34424C') . "'/><path d='M202 91v30M187 106h30' stroke='#33343A' stroke-width='3'/>"
            . $p('M158 176v-28a9 11 0 0118 0v28zM230 176v-28a9 11 0 0118 0v28zM112 122v-18a8 10 0 0116 0v18z', $dark ? '#F2C04A' : '#26303A') . $p('M190 190v-26a12 14 0 0124 0v26z', '#3A2213'),
        'pent' => $p('M126 220V78h148v142z', '#3A4050') . $win(138, 90, 7, 6, 19, 21, 10, 13) . $p('M144 78V44h112v34z', '#20242E') . $p('M150 50h100v24H150z', $dark ? '#F2C04A' : '#5A7480') . $p('M174 50h3v24h-3zM199 50h3v24h-3zM224 50h3v24h-3zM118 74h164v5H118z', '#CFCAC0') . $p('M198 44V20h3v24z', '#CFCAC0'),
        'dome' => $p('M0 220v-32c110-52 270-56 400-10v42z', '#26382F') . $p('M128 160v-48h146v48z', '#C9C2AE') . $p('M142 112a58 58 0 01116 0z', '#8C9298') . $p('M194 56l14-3 14 62h-20z', '#1A1C22') . "<path d='M202 70L236 26' stroke='#B98A3A' stroke-width='9'/>" . $win(140, 124, 3, 1, 18, 0, 10, 18) . $win(232, 124, 2, 1, 18, 0, 10, 18) . $p('M192 160v-28h18v28z', '#17110E'),
        'manor' => $p('M64 190V92h272v98z', '#6B6558') . $p('M56 94l24-28h240l24 28z', '#2C2E35') . $p('M168 190V66l32-26 32 26v124z', '#7A7365') . $p('M160 68l40-34 40 34z', '#2C2E35') . $p('M92 70V44h14v26zM294 70V44h14v26z', '#5A3B30') . $win(78, 104, 4, 2, 22, 38, 11, 22) . $win(244, 104, 4, 2, 22, 38, 11, 22) . $win(182, 82, 2, 2, 24, 30, 12, 20) . $door(189, 23, 42, '#3A2213') . $p('M10 190v-34h5v34zM385 190v-34h5v34z', '#0E0E11'),
        'wing' => $p('M50 190V70h300v120z', '#C3C7C0') . $p('M44 62h312v9H44z', '#8D938F') . $win(62, 82, 12, 3, 24, 34, 12, 20) . $p('M50 104h300v4H50zM50 138h300v4H50z', '#8D938F') . $p('M184 190v-32h32v32z', '#2A3436') . $p('M194 40h12v8h8v11h-8v8h-12v-8h-8V48h8z', '#8E2F2A'),
        'embassy' => $p('M76 190V72h248v118z', '#B9AE96') . $p('M68 74h264v-9H68zM116 66l84-32 84 32z', '#D6CBB2') . implode('', array_map(fn (int $i): string => $p('M' . (126 + $i * 34) . ' 176V80h11v96z', '#E2D9C3'), range(0, 4))) . $win(86, 88, 1, 2, 0, 44, 15, 26) . $win(300, 88, 1, 2, 0, 44, 15, 26) . $p('M112 176h176v14H112z', '#D6CBB2') . $p('M188 176v-46h24v46z', '#17110E') . $p('M199 34V6h3v28z', '#222') . $p('M202 7h34v9h-34z', '#8E2F2A') . $p('M202 16h34v9h-34z', '#C9A24B'),
        'cruiser' => $p('M0 158h400v62H0z', '#1D3440') . $p('M20 130h360l-34 46H52z', '#5B656E') . $p('M42 164h314l-10 12H52z', '#7A2F2A') . $p('M120 130v-26h170v26zM160 104V78h84v26z', '#6E7983') . $p('M182 78V44h16v34zM218 78V52h14v26z', '#454E56') . $p('M194 44V14h3v30z', '#2A2F35') . $win(130, 110, 9, 1, 17, 0, 9, 9) . $win(168, 84, 5, 1, 15, 0, 9, 9) . $p('M62 130v-14h34v14zM300 130v-14h34v14z', '#454E56') . $p('M22 118h44v4H22zM330 118h48v4h-48z', '#2A2F35'),
        'keep' => $p('M0 220v-26l110-26h190l100 24v28z', '#2A302E') . $p('M104 176V70h192v106z', '#6A6C70') . $p('M84 178V50h46v128zM270 178V50h46v128z', '#5C5E63') . $p('M80 52V38h11v8h10v-8h12v8h10v-8h11v14zM266 52V38h11v8h10v-8h12v8h10v-8h11v14zM130 70V58h14v7h14v-7h14v7h14v-7h14v7h14v-7h14v7h14v-7h14v7h14v-7h12v12z', '#45474C')
            . $win(102, 72, 1, 3, 0, 32, 8, 18) . $win(288, 72, 1, 3, 0, 32, 8, 18) . $win(150, 90, 5, 1, 24, 0, 9, 20) . $p('M182 176v-34a18 20 0 0136 0v34z', '#17110E') . "<path d='M190 176v-46M200 176v-52M210 176v-46M184 146h32M184 160h32' stroke='#45474C' stroke-width='2'/>",
        'hotel' => $p('M84 190V34h232v156z', '#5E3A3A') . $p('M76 34h248v-9H76z', '#C9A24B') . estate_windows(0, false, 98, 48, 10, 5, 21, 24, 11, 15) . $p('M182 72h11v15h-11z', '#F2C04A') . $p('M160 190v-30h80v30z', '#2A1816') . $p('M150 162h100l-8-12h-84z', '#C9A24B') . $p('M168 190v-24h64v24z', $dark ? '#E0A53A' : '#3B4A50') . $p('M160 24V6h80v18z', '#17110E') . "<text x='200' y='20' text-anchor='middle' font-family='sans-serif' font-size='14' font-weight='700' letter-spacing='3' fill='#F2C04A'>HOTEL</text>",
        // ---- the great houses
        'skyline' => $p('M112 220V96h176v124z', '#262C3A') . $win(122, 158, 9, 3, 18, 21, 11, 13) . $p('M112 146h176v5H112z', '#CFCAC0') . $p('M124 146v-32h152v32zM140 110V80h120v30zM158 76V46h84v30z', $dark ? '#F2C04A' : '#7FA0AC')
            . $p('M118 110h164v5H118zM134 76h132v5H134zM152 42h96v5h-96z', '#E9E3D3') . $p('M150 115h3v31h-3zM180 115h3v31h-3zM216 115h3v31h-3zM246 115h3v31h-3zM168 81h3v29h-3zM198 81h3v29h-3zM228 81h3v29h-3zM199 47h3v29h-3z', '#20242E')
            . $p('M242 110h36v-6h-36zM118 146h30v-7h-30z', '#3FB8C4') . $p('M262 42h2V18h-2zM248 18h30v2h-30z', '#CFCAC0') . $p('M253 24h20l8 6-8 6h-14z', '#8E2F2A') . $p('M282 29h18v2h-18zM298 24h3v10h-3z', '#8E2F2A')
            . $p('M126 104c-7-9-3-16 0-20 4 5 7 12 0 20zM136 104c-6-8-3-14 0-17 3 4 6 10 0 17z', '#2F5A41'),
        'cliff' => $p('M0 188h400v32H0z', '#1D3A48') . $p('M400 220H150l14-34-10-22 22-18v-16h224z', '#3B3A3C') . $p('M176 146l-22 18 10 22-14 34h40l-4-40 10-34z', '#504E50') . $p('M108 128h210v6H108z', '#E9E3D3') . $p('M124 128V94h180v34z', $dark ? '#F2C04A' : '#7FA0AC')
            . $p('M96 88h220v7H96z', '#E9E3D3') . $p('M184 88V58h140v30z', $dark ? '#E0A53A' : '#6F929F') . $p('M168 52h172v7H168z', '#E9E3D3') . $p('M318 128V59h26v71z', '#8A7B66') . $p('M154 95h3v33h-3zM190 95h3v33h-3zM226 95h3v33h-3zM262 95h3v33h-3zM220 59h3v29h-3zM256 59h3v29h-3zM290 59h3v29h-3z', '#20242E')
            . $p('M62 134h112v8H62z', '#3FB8C4') . $p('M58 142h118v5H58z', '#E9E3D3') . $p('M70 147h5v12h-5z', '#8A7B66') . $p('M362 130V92h4v38z', '#5B3A24') . $p('M364 92c-22-10-26 2-28 8 10-6 20-6 28-8zm0 0c22-10 26 2 28 8-10-6-20-6-28-8zm0 0c-10-18-22-12-26-8 12-1 20 3 26 8zm0 0c10-18 22-12 26-8-12-1-20 3-26 8z', '#2F5A41')
            . "<path d='M10 200h60M90 208h40M20 214h50' stroke='#4E7482' stroke-width='2'/>",
        'palace' => $p('M0 189h400v31H0z', $ground) . $p('M40 190v-72h320v72z', '#DDD5C2') . $p('M34 112h332v8H34z', '#F0EADB') . $p('M130 190V92h140v98z', '#E9E2D0') . $p('M122 92l78-34 78 34z', '#F6F1E4') . $p('M168 62a32 32 0 0164 0z', '#C9A24B') . $p('M197 32V16h6v16z', '#C9A24B') . $p('M158 62h84v5h-84z', '#C9A24B')
            . implode('', array_map(fn (int $i): string => $p('M' . (138 + $i * 23) . ' 186V98h9v88z', '#FBF8EF'), range(0, 5))) . $win(52, 130, 4, 1, 20, 0, 11, 34) . $win(276, 130, 4, 1, 20, 0, 11, 34) . $p('M188 186v-46a12 12 0 0124 0v46z', '#7A2326') . $p('M126 184h148v6H126z', '#F6F1E4')
            . $p('M46 112V96h8v16zM106 112V96h8v16zM286 112V96h8v16zM346 112V96h8v16z', '#C9A24B') . $p('M160 212h80l-8-14h-64z', '#CFC6B0') . $p('M172 200h56v6h-56z', '#3FB8C4') . "<path d='M200 202v-18M200 184q-14-4-16 14M200 184q14-4 16 14' stroke='#A9DDE4' stroke-width='2.500' fill='none'/>",
        'yacht' => $p('M0 168h400v52H0z', '#1D3A48') . $p('M18 140h352l22-10-34 54H48z', '#F4F1EA') . $p('M30 158h346l-8 8H36z', '#1B2A44') . $p('M66 140v-24h238l26 24z', '#E6E1D5') . $p('M92 116V94h170l24 22z', '#F4F1EA') . $p('M122 94V74h102l22 20z', '#E6E1D5')
            . $p('M74 122h218l12 12H74zM100 99h160l12 11H100zM130 79h92l10 10H130z', $dark ? '#F2C04A' : '#2F4A58') . $p('M176 74V46h5v28zM162 54h34v4h-34z', '#8C9298') . "<circle cx='178' cy='44' r='6' fill='#F4F1EA'/>" . $p('M20 136h54v4H20z', '#B98A3A')
            . $p('M30 118h26l8 7-8 7H40z', '#8E2F2A') . $p('M14 122h20v3H14zM12 116h3v12h-3zM22 112h50v2H22zM46 112h3v7h-3zM36 132h24v3H36z', '#17181C') . $p('M306 192h52l-6 11h-40z', '#F4F1EA') . $p('M322 192l5-8h14l6 8z', '#2F4A58') . "<path d='M6 190h110M150 206h110M20 212h60' stroke='#4E7482' stroke-width='2'/>",
        'chateau' => $p('M0 184h400v36H0z', '#24422F') . $p('M0 196h400v24H0z', '#1D3A48') . $p('M84 190v-76h232v76z', '#D9CFBA') . $p('M76 116l22-32h204l22 32z', '#34425A') . $p('M50 194V84h42v110zM308 194V84h42v110z', '#CBBFA6') . $p('M44 86l27-58 27 58zM302 86l27-58 27 58z', '#34425A')
            . $p('M160 190V80h80v110z', '#E3DAC6') . $p('M152 82l48-56 48 56z', '#3D4D68') . $p('M118 190V98h24v92zM258 190V98h24v92z', '#CBBFA6') . $p('M112 100l18-44 18 44zM252 100l18-44 18 44z', '#34425A') . $p('M70 28V14h2v14zM328 28V14h2v14zM199 26V8h2v18z', '#C9A24B') . $p('M201 8h16l-4 5 4 5h-16zM72 14h12l-3 4 3 4H72zM330 14h12l-3 4 3 4h-12z', '#8E2F2A')
            . $win(62, 100, 1, 3, 0, 28, 16, 18) . $win(320, 100, 1, 3, 0, 28, 16, 18) . $win(172, 94, 3, 2, 21, 28, 13, 20) . $win(96, 130, 1, 2, 0, 28, 12, 18) . $win(292, 130, 1, 2, 0, 28, 12, 18) . $p('M184 194v-32a16 16 0 0132 0v32z', '#3A2213') . $p('M178 194h44l16 26h-76z', '#8A6A42') . "<path d='M182 164l-12 40M218 164l12 40' stroke='#17181C' stroke-width='2'/>",
        'blackfin' => $p('M0 176h400v44H0z', '#12303D') . ($dark ? "<path d='M128 94L-10 34v34zM290 90L410 16v40z' fill='#F7E7B0' opacity='.2'/>" : '')
            . $p('M44 190l34-34 24-6 26-52 26-16 40-68 30 30 18-8 40 62 26 14 22 40 26 10 22 28z', '#343941') . $p('M194 14l30 30 18-8 14 22-20 4-14-8-18 16-18-10-14 4z', '#DDE3E8') . $p('M194 14l-40 68-26 16-26 52-24 6-34 34h96l22-60z', '#262A31')
            . $p('M158 190v-34a42 38 0 0184 0v34z', '#8B9098') . $p('M166 190v-33a34 31 0 0168 0v33z', '#3D434C') . "<circle cx='200' cy='160' r='15' fill='#5C636E'/><circle cx='200' cy='160' r='5' fill='#E3B53A'/><path d='M200 145v30M185 160h30' stroke='#22262C' stroke-width='3'/>"
            . $p('M150 104h100v14H150zM166 74h66v11h-66z', $dark ? '#F2C04A' : '#6F8B97') . $p('M150 118h100v4H150zM166 85h66v3h-66zM174 104h3v14h-3zM199 104h3v14h-3zM224 104h3v14h-3zM198 74h3v11h-3z', '#1B1E24')
            . implode('', array_map(fn (array $g): string => $p("M{$g[0]} {$g[1]}v-20h16v20z", '#5B6067') . $p('M' . ($g[0] - 3) . ' ' . ($g[1] - 20) . 'h22v-5h-22z', '#23262C') . $p('M' . ($g[0] + 5) . ' ' . ($g[1] - 25) . 'h7v-6h-7z', '#0E0F12') . "<path d='M" . ($g[0] + 8) . ' ' . ($g[1] - 28) . 'l' . 24 * $g[2] . "-8' stroke='#0E0F12' stroke-width='3.500'/>", [[74, 172, -1], [116, 122, -1], [274, 118, 1], [312, 170, 1]]))
            . $p('M36 190h328l10 8H26z', '#4A4640') . $p('M192 190h16v18h-16z', '#6A5240') . implode('', array_map(fn (array $f): string => $p("M{$f[0]} {$f[1]}c4-2 9-10 " . ($f[2] > 0 ? '18-14' : '6-15') . " 0 6 1 11 8 14z", '#0B0F14') . $p('M' . ($f[0] - 8) . ' ' . ($f[1] + 1) . 'h42v1.500h-42z', '#7FA3AE'), [[34, 188, 1], [92, 208, 1], [318, 206, 1], [352, 186, 1], [206, 213, 1]])),
        'mountain' => $p('M-10 220L70 104l34 26 62-108 40 44 26-22 64 88 34-20 80 108z', '#3A3F48') . $p('M166 22l40 44 26-22 20 28-22 8-18-6-20 14-22-14-24 12z', '#E6EAEE') . $p('M166 22l-62 108 20 90h50z', '#2C3038') . $p('M124 196v-46a76 60 0 01152 0v46z', '#17181C')
            . $p('M134 196v-44a66 52 0 01132 0v44z', $dark ? '#E0A53A' : '#4A565E') . $p('M134 196v-44a66 52 0 0126-42v86zM266 196v-44a66 52 0 00-26-42v86z', '#7A838A') . $p('M144 130h8v60h-8zM248 130h8v60h-8z', '#E3B53A') . $p('M176 176h50l12 8-12 6h-44z', '#26303A') . $p('M168 168h64v3h-64zM198 168h3v9h-3z', '#17181C')
            . $p('M100 196h200l40 24H60z', '#4A4D54') . $p('M196 200h8v5h-8zM194 210h12v6h-12z', '#E3B53A') . $win(282, 142, 3, 2, 17, 18, 9, 9) . $p('M328 118V84h3v34z', '#8C9298') . "<circle cx='329.500' cy='83' r='3.500' fill='#F2555A'/>",
        'tower' => $p('M0 189h400v31H0z', $ground) . $p('M126 190V60l74-44 74 44v130z', '#1E2733') . $p('M200 16l74 44v130h-74z', '#2A3646') . estate_windows($rank + 3, $dark, 134, 66, 4, 7, 16, 17, 11, 11) . estate_windows($rank + 5, $dark, 208, 66, 4, 7, 16, 17, 11, 11, '#FFE08A') . $p('M126 60l74-44 74 44-74-20z', '#E3B53A') . $p('M198 16V0h4v16z', '#E3B53A')
            . $p('M124 118h152v4H124z', '#E3B53A') . $p('M88 190v-46h38v46zM274 190v-46h38v46z', '#26303E') . $win(94, 152, 2, 2, 16, 18, 10, 11) . $win(282, 152, 2, 2, 16, 18, 10, 11) . $p('M170 190v-18h60v18z', $dark ? '#F2C04A' : '#7FA0AC') . $p('M160 168h80v5h-80z', '#E3B53A') . $p('M186 190h28l16 30h-60z', '#8E2F2A'),
        'crown' => $p('M0 189h400v31H0z', $ground) . $p('M150 190v-60l-10-6 60-44 60 44-10 6v60z', '#17181D') . $p('M24 190V96h126v94zM250 190V96h126v94z', '#4A4038') . $p('M14 98l22-30h108l16 30zM240 98l16-30h108l22 30z', '#1E1C22') . $p('M128 190V84h144v106z', '#5A4E43') . $p('M118 86l82-52 82 52z', '#1E1C22') . $p('M128 84h144v5H128zM24 96h104v4H24zM272 96h104v4H272z', '#C9A24B')
            . $p('M182 62l6-14 12 9 12-9 6 14z', '#E3B53A') . $p('M58 68V40h14v28zM96 68V46h12v22zM292 68V46h12v22zM328 68V40h14v28z', '#3A2A24') . $win(36, 110, 4, 2, 23, 36, 13, 24) . $win(284, 110, 4, 2, 23, 36, 13, 24) . $win(142, 100, 2, 2, 20, 40, 12, 28) . $win(226, 100, 2, 2, 20, 40, 12, 28) . $p('M184 190v-54a16 16 0 0132 0v54z', '#2A120E')
            . $p('M199 122h2v68h-2z', '#C9A24B') . $p('M0 190v-24h112v24zM288 190v-24h112v24z', '#2A2826') . $p('M106 190v-36h14v36zM280 190v-36h14v36z', '#6B5D4C') . $p('M104 154l4-12h10l4 12zM278 154l4-12h10l4 12z', '#E3B53A') . $p('M176 190h48l26 30H150z', '#7A2326'),
        default => (function () use ($p, $win, $door, $rank): string {
            $floors = min(1 + intdiv($rank, 3), 5);
            $w = 110 + min($rank, 10) * 13;
            $x = 200 - intdiv($w, 2);
            $top = 190 - $floors * 28 - 10;
            return $p("M{$x} 190V{$top}h{$w}V190z", ['#6B4C39', '#57606B', '#7A5A2E', '#4C5D53', '#6A4450', '#4E5478'][$rank % 6]) . $p('M' . ($x - 8) . " {$top}L200 " . ($top - 30) . 'L' . ($x + $w + 8) . " {$top}z", '#2C2C32')
                . $win($x + 14, $top + 10, intdiv($w - 20, 26), $floors, 26, 28, 12, 16) . $door(190);
        })(),
    };
    if (!in_array($kind, ['pent', 'boat', 'cruiser', 'dome', 'keep', 'skyline', 'cliff', 'yacht', 'chateau', 'mountain', 'palace', 'tower', 'crown', 'blackfin'], true)) {
        $o .= $p('M0 189h400v31H0z', $ground) . $p('M0 189h400v3H0z', '#3B3F45');
    }
    // ---- what the owner has put on it
    if (($on['lights'] ?? 0) > 0) {
        foreach (array_slice([38, 362, 118], 0, (int)$on['lights']) as $x) {
            $o .= "<path d='M{$x} 214v-78' stroke='#0B0B0D' stroke-width='4'/><path d='M" . ($x - 9) . " 136h18l-4-10h-10z' fill='#0B0B0D'/>" . ($dark ? "<path d='M" . ($x - 6) . ' 137h12l30 78h-72z' . "' fill='#FFE3A0' opacity='.2'/>" : '') . "<circle cx='{$x}' cy='138' r='4' fill='#FFE3A0'/>";
        }
    }
    if (($on['camera'] ?? 0) > 0) {
        $o .= "<path d='M20 214V96h36' stroke='#0B0B0D' stroke-width='4' fill='none'/><path d='M44 92h30v13H44z' fill='#C9CCD0'/><path d='M74 95h7v7h-7z' fill='#0B0B0D'/><circle cx='50' cy='98' r='2.500' fill='#F2555A'/>";
    }
    if (($on['alarm'] ?? 0) > 0) {
        $o .= "<path d='M252 116h22v18h-22z' fill='#8E2F2A' stroke='#0B0B0D' stroke-width='2'/><circle cx='263' cy='125' r='5' fill='#F6D478'/>";
    }
    if (($on['guards'] ?? 0) > 0) {
        foreach (array_slice([164, 236, 288], 0, (int)$on['guards']) as $x) {
            $o .= "<g transform='translate({$x} 166)'><path d='M-9 46l2-32h14l2 32h-6l-3-20-3 20z' fill='#0E0F14'/><circle cy='7' r='5.500' fill='#B98A6A'/><path d='M-9 5h18v-2h-4l-1-6h-8l-1 6h-4z' fill='#0E0F14'/></g>";
        }
    }
    for ($i = 0; $i < min(2, (int)($on['dog'] ?? 0)); $i++) {
        $o .= "<g transform='translate(" . (96 + $i * 210) . " 188) scale(" . (.8 + .12 * (int)$on['dog']) . ")'><path d='M0 26V10q0-6 8-6h18l6-10 5 5 8 2-1 5-8 2-3 7v11h-4V17H8v9H4V16l-6-8z' fill='#17120F'/><path d='M30 5l8 2' stroke='#C9A24B' stroke-width='2.500'/></g>";
    }
    return "<svg class='es-pic' viewBox='0 0 400 220' preserveAspectRatio='xMidYMax slice' " . ($label !== '' ? "role='img' aria-label='" . e($label) . "'" : "aria-hidden='true'") . ">{$o}</svg>";
}

function estate_vault_art(int $tier, float $full = 0): string
{
    $o = "<path d='M0 0h360v220H0z' fill='#1B1C20'/><path d='M0 0h360v14H0zM0 206h360v14H0z' fill='#101114'/>";
    for ($i = 0; $i < 9; $i++) {
        $o .= "<path d='M" . ($i * 44 - 8) . " 14v192' stroke='#121317' stroke-width='3'/>";
    }
    if ($tier < 1) {
        return "<svg class='es-vault' viewBox='0 0 360 220' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>{$o}<path d='M112 50h136v136H112z' fill='#0B0B0D'/><path d='M112 50h136v136H112z' fill='none' stroke='#6A4234' stroke-width='6' stroke-dasharray='22 5'/><path d='M130 186v-20h34v20zM170 186v-12h26v12z' fill='#6A4234'/></svg>";
    }
    [$face, $rim, $bolt] = [1 => ['#4C5358', '#2B2F33', '#8C9298'], ['#3F5048', '#22302A', '#B98A3A'], ['#7A838A', '#474E55', '#C9CCD0'], ['#8B9298', '#3A4047', '#E3B53A'], ['#A98544', '#4A3A1C', '#F6D478'], ['#C9A24B', '#2B2F33', '#FFF1B8'], ['#2A2D35', '#C9A24B', '#FFE08A']][min($tier, 7)];
    $size = 58 + $tier * 7;
    $gold = '';
    for ($i = 0, $n = (int)round($full * 14); $i < $n; $i++) {                  // what is stacked beside it
        $gold .= "<path d='M" . (14 + $i % 5 * 15) . ' ' . (194 - intdiv($i, 5) * 11) . "h13v9h-13z' fill='" . ($i % 3 ? '#6F9A6A' : '#5C8558') . "' stroke='#26382A'/>";
    }
    $o .= $tier < 3 ? "<path d='M" . (200 - $size) . ' ' . (110 - $size) . 'h' . 2 * $size . 'v' . 2 * $size . 'h-' . 2 * $size . "z' fill='{$rim}'/><path d='M" . (210 - $size) . ' ' . (120 - $size) . 'h' . (2 * $size - 20) . 'v' . (2 * $size - 20) . 'h-' . (2 * $size - 20) . "z' fill='{$face}'/>"
        : "<circle cx='200' cy='110' r='{$size}' fill='{$rim}'/><circle cx='200' cy='110' r='" . ($size - 10) . "' fill='{$face}'/>";
    for ($i = 0, $n = 4 + $tier * 2; $i < $n; $i++) {
        $a = 2 * M_PI * $i / $n + .4;
        $d = $size - 5 - ($tier < 3 ? 12 : 0);
        $o .= "<circle cx='" . round(200 + cos($a) * $d, 1) . "' cy='" . round(110 + sin($a) * $d, 1) . "' r='4.500' fill='{$bolt}'/>";
    }
    $o .= "<circle cx='200' cy='110' r='22' fill='{$rim}'/><circle cx='200' cy='110' r='15' fill='{$face}' stroke='{$bolt}' stroke-width='2.500'/><g class='es-wheel'><path d='M200 74v72M164 110h72M175 85l50 50M225 85l-50 50' stroke='{$bolt}' stroke-width='5' stroke-linecap='round'/></g><circle cx='200' cy='110' r='8' fill='{$bolt}'/>";
    return "<svg class='es-vault' viewBox='0 0 360 220' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>{$o}{$gold}</svg>";
}

/** Inside, with the lamps out: what is on the other side of the hall. $what is a key of MCC_BREAK_EVENTS, or 'run'. */
function estate_inside_art(string $what): string
{
    $p = fn (string $d, string $f, string $more = ''): string => "<path d='{$d}' fill='{$f}'{$more}/>";
    $o = $p('M0 0h400v220H0z', '#0F1117') . $p('M0 172h400v48H0z', '#0A0B0F') . $p('M34 34h62v138H34z', '#171A22') . $p('M40 40h50v60H40z', '#25304A') . $p('M64 40h3v60h-3zM40 69h50v3H40z', '#171A22') . $p('M40 172l50 0 70 48H60z', '#25304A', " opacity='.45'");
    for ($i = 0; $i < 7; $i++) {                                         // the stairs
        $o .= $p('M' . (236 + $i * 24) . ' ' . (172 - $i * 20) . 'h170v24h-170z', $i % 2 ? '#1B1F29' : '#171A22');
    }
    $o .= "<path d='M232 132L392-4' stroke='#2B2230' stroke-width='6'/>" . match ($what) {
        'dog' => $p('M150 172v-26q0-10 14-10h28l10-16 8 8 14 4-2 9-13 3-5 12v16h-7v-14h-26v14h-7v-14l-8-9z', '#050507') . "<circle cx='208' cy='132' r='2.600' fill='#F2C04A'/><circle cx='216' cy='133' r='2.600' fill='#F2C04A'/>",
        'guard' => $p('M322 60L150 172h210z', '#FFE3A0', " opacity='.16'") . $p('M312 112l4-46h22l4 46h-9l-6-26-6 26z', '#050507') . "<circle cx='327' cy='54' r='8' fill='#8A6448'/>" . $p('M312 51h30v-3h-7l-2-9h-12l-2 9h-7z', '#050507') . "<circle cx='310' cy='80' r='6' fill='#FFE3A0'/><circle cx='310' cy='80' r='22' fill='#FFE3A0' opacity='.25'/>",
        'sleeper' => $p('M330 40h52v72h-52z', '#D9A93A', " opacity='.75'") . $p('M344 112l5-46q7-8 15 0l5 46z', '#0A0B0F') . "<circle cx='356' cy='56' r='9' fill='#0A0B0F'/>" . $p('M347 52l18-18-2 20z', '#0A0B0F'),
        'clock' => $p('M168 172V62q18-20 36 0v110z', '#3A2213') . $p('M176 104h20v56h-20z', '#17110E') . "<circle cx='186' cy='80' r='13' fill='#E6DAB9'/><path d='M186 71v9l6 3' stroke='#17110E' stroke-width='2' fill='none'/><g class='es-swing'><path d='M186 104v34' stroke='#B98A3A' stroke-width='2'/><circle cx='186' cy='142' r='6' fill='#E3B53A'/></g>",
        default => "<g class='es-blue'>" . $p('M40 40h50v60H40z', '#4F7BE0', " opacity='.8'") . $p('M40 172l50 0 90 48H60z', '#4F7BE0', " opacity='.35'") . '</g>' . $p('M196 172l-16-22 10-22 16 8 14-8 3 5-16 12-5 14 14 6-2 22h-6v-17z', '#050507') . "<circle cx='206' cy='122' r='7' fill='#050507'/>",
    };
    return "<svg class='es-pic' viewBox='0 0 400 220' preserveAspectRatio='xMidYMax slice' aria-hidden='true'>{$o}</svg>";
}
