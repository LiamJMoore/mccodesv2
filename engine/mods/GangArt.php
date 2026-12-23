<?php
declare(strict_types=1);

/**
 * What a gang looks like: its emblem, wherever a gang is shown, and its headquarters, cut open so every room can be seen.
 *
 * An emblem is a short string, "shape-field-mark-charge", kept in v4_gang. A gang that has not chosen one has the shield
 * its number gives it. Fields are all dark and marks all light, so no choice can make one that cannot be read.
 */
const MCC_EMBLEM_SHAPES = [
    'shield' => ['Shield', 'M6 6L32 2L58 6V38C58 54 46 64 32 70C18 64 6 54 6 38Z'],
    'heater' => ['Flat top', 'M6 5H58V36C58 52 44 64 32 70C20 64 6 52 6 36Z'],
    'round' => ['Round', 'M32 7A29 29 0 0 1 32 65A29 29 0 0 1 32 7Z'],
    'banner' => ['Banner', 'M9 3H55V69L32 57L9 69Z'],
    'diamond' => ['Diamond', 'M32 1L62 36L32 71L2 36Z'],
    'hex' => ['Bolt head', 'M32 3L60 19V53L32 69L4 53V19Z'],
];
const MCC_EMBLEM_FIELDS = ['oxblood' => ['Oxblood', '#7A2E2B'], 'harbour' => ['Harbour', '#24465C'], 'bottle' => ['Bottle', '#2F5140'], 'plum' => ['Plum', '#57406B'], 'tobacco' => ['Tobacco', '#6B4A22'], 'slate' => ['Slate', '#3A3D45'], 'soot' => ['Soot', '#1C1B1E'], 'wine' => ['Wine', '#74304F']];
const MCC_EMBLEM_MARKS = ['brass' => ['Brass', '#E3B53A'], 'bone' => ['Bone', '#E9E1CB'], 'tin' => ['Tin', '#C2CBD0'], 'rose' => ['Rose', '#EBA79C'], 'mint' => ['Mint', '#A5D6B7'], 'sky' => ['Sky', '#A3CBE6']];
/** Drawn to sit around the middle of a 64 by 72 field. Holes come out by the even-odd rule. */
const MCC_EMBLEM_CHARGES = [
    'letters' => ['Letters', ''],
    'crown' => ['Crown', 'M15 47L12 25L23 34L32 19L41 34L52 25L49 47ZM15 50H49V55H15Z'],
    'key' => ['Key', 'M32 16A10 10 0 0 1 35 35.500V46H42V51H38V54H42V59H29V35.500A10 10 0 0 1 32 16ZM32 21.500A4.500 4.500 0 0 0 32 30.500A4.500 4.500 0 0 0 32 21.500Z'],
    'dagger' => ['Dagger', 'M32 60L27 51V31H18V26H28V17A4 4 0 0 1 36 17V26H46V31H37V51Z'],
    'anchor' => ['Anchor', 'M32 14A6 6 0 0 1 35 25V29H43V34H35V52C41 51 45 47 46 43L42 44L49 35L53 45L50 43.500C48 52 41 58 32 59C23 58 16 52 14 43.500L11 45L15 35L22 44L18 43C19 47 23 51 29 52V34H21V29H29V25A6 6 0 0 1 32 14ZM32 17.500A2.500 2.500 0 0 0 32 22.500A2.500 2.500 0 0 0 32 17.500Z'],
    'dice' => ['Die', 'M17 22A3 3 0 0 1 20 19H44A3 3 0 0 1 47 22V48A3 3 0 0 1 44 51H20A3 3 0 0 1 17 48ZM24 24A3 3 0 0 0 24 30A3 3 0 0 0 24 24ZM40 24A3 3 0 0 0 40 30A3 3 0 0 0 40 24ZM32 32A3 3 0 0 0 32 38A3 3 0 0 0 32 32ZM24 40A3 3 0 0 0 24 46A3 3 0 0 0 24 40ZM40 40A3 3 0 0 0 40 46A3 3 0 0 0 40 40Z'],
    'skull' => ['Skull', 'M32 16C43 16 49 23 49 32C49 38 46 42 42 44V54H22V44C18 42 15 38 15 32C15 23 21 16 32 16ZM25 29A4.500 4.500 0 0 0 25 38A4.500 4.500 0 0 0 25 29ZM39 29A4.500 4.500 0 0 0 39 38A4.500 4.500 0 0 0 39 29ZM32 38L29.500 43H34.500ZM27 48V54H29V48ZM35 48V54H37V48Z'],
    'spade' => ['Spade', 'M32 14C36 23 50 29 50 39C50 46 41 49 35.500 43.500C35.500 50 37 54 41 57H23C27 54 28.500 50 28.500 43.500C23 49 14 46 14 39C14 29 28 23 32 14Z'],
    'bolt' => ['Bolt', 'M37 13L16 40H29L25 60L48 31H35Z'],
    'eye' => ['Eye', 'M10 36C20 21 44 21 54 36C44 51 20 51 10 36ZM32 27.500A8.500 8.500 0 0 0 32 44.500A8.500 8.500 0 0 0 32 27.500ZM32 32A4 4 0 0 1 32 40A4 4 0 0 1 32 32Z'],
    'hat' => ['Hat', 'M20 38C19 27 21 19 27 19C30 19 31 21 33 21C36 21 37 19 40 20C45 21 45 29 45 38ZM19 41H46C49 41 53 40 56 38C54 46 44 50 32 50C20 50 10 46 8 38C11 40 16 41 19 41Z'],
    'bell' => ['Bell', 'M32 14A4 4 0 0 1 35.500 20C43 22 45 28 45 37C45 43 47 45 50 48V51H14V48C17 45 19 43 19 37C19 28 21 22 28.500 20A4 4 0 0 1 32 14ZM27 54H37A5 5 0 0 1 27 54Z'],
    'canary' => ['Canary', 'M12 30L20 27C22 21 29 20 33 25C39 32 46 36 55 38L48 41L53 47L42 46C38 49 35 50 32 50L34 57H30L28 50C20 48 17 40 20 31ZM24 26A1.700 1.700 0 0 0 24 29.400A1.700 1.700 0 0 0 24 26Z'],
];

/** The parts of an emblem string as [shape, field, mark, charge], or null if it is not one. */
function emblem_read(string $emblem): ?array
{
    $p = explode('-', $emblem);
    return count($p) === 4 && isset(MCC_EMBLEM_SHAPES[$p[0]], MCC_EMBLEM_FIELDS[$p[1]], MCC_EMBLEM_MARKS[$p[2]], MCC_EMBLEM_CHARGES[$p[3]]) ? $p : null;
}

function gang_set_emblem(int $gang, int $by, string $shape, string $field, string $mark, string $charge): array
{
    global $db;
    return gang_act($gang, $by, 'president', function () use ($db, $gang, $shape, $field, $mark, $charge) {
        $emblem = "{$shape}-{$field}-{$mark}-{$charge}";
        if (emblem_read($emblem) === null) {
            gang_refuse('Pick a shape, two colours and something to put on it.');
        }
        $db->run('INSERT INTO `v4_gang` (`gang`, `emblem`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `emblem` = VALUES(`emblem`)', [$gang, $emblem]);
        $GLOBALS['mcc_emblems'] = null;
        return [];
    });
}

/** Every gang's emblem and rank, read once however many are on the page. */
function gang_looks(): void
{
    global $db;
    if (!isset($GLOBALS['mcc_emblems'])) {
        $all = $db->all("SELECT `gang`, `emblem`, `grade` FROM `v4_gang` WHERE `emblem` <> '' OR `grade` > 1");
        $GLOBALS['mcc_emblems'] = array_column($all, 'emblem', 'gang');
        $GLOBALS['mcc_grades'] = array_column($all, 'grade', 'gang');
    }
}

/** [field colour, mark colour, emblem parts or null] for a gang: those it chose, or those its number gives it. */
function gang_colours(int $gang): array
{
    gang_looks();
    $p = emblem_read((string)($GLOBALS['mcc_emblems'][$gang] ?? ''));
    if ($p !== null) {
        return [MCC_EMBLEM_FIELDS[$p[1]][1], MCC_EMBLEM_MARKS[$p[2]][1], $p];
    }
    $old = [['#7A2E2B', '#C9A24B'], ['#24465C', '#C8CDD0'], ['#2F5140', '#D8CDA8'], ['#57406B', '#D3B26A'], ['#6B4A22', '#E2D6B8'], ['#3A3D45', '#C4574E'], ['#1F5A5A', '#E0A95A'], ['#74304F', '#D9D3C4']];
    $r = art_random($gang * 7919 + 13);
    return [...$old[$r(0, count($old) - 1)], null];
}

function gang_letters(string $name, string $tag): string
{
    $words = preg_split('/[^A-Za-z0-9]+/', $tag !== '' ? $tag : $name, -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    return strtoupper(count($words) > 1 ? $words[0][0] . $words[1][0] : substr($words[0], 0, 2));
}

/**
 * The gang's crest: the emblem it chose, or a shield whose colours and pattern come from its number, with the letters of its tag or name on it.
 * What its rank has earned it stands round the shield, except where the crest is too small to show it, or $plain.
 */
function gang_crest(int $gang, string $name, string $tag = '', int $size = 64, bool $plain = false): string
{
    [$field, $mark, $p] = gang_colours($gang);
    $grade = $plain ? 1 : (int)($GLOBALS['mcc_grades'][$gang] ?? 1);
    $h = (int)round($size * 1.125);
    if ($grade > 1) {
        $bare = gang_crest_shield($gang, $name, $tag, $size, $field, $mark, $p);
        // a second line round it is the Outfit's, and all there is room for on a small one
        $outline = $p !== null ? MCC_EMBLEM_SHAPES[$p[0]][1] : MCC_EMBLEM_SHAPES['shield'][1];
        $ring = "<path d='{$outline}' transform='translate(32 36) scale(1.14) translate(-32 -36)' fill='#0C0C0E' stroke='{$mark}' stroke-width='2'/>";
        if ($size < 40 || $grade === 2) {
            return "<svg class='crest' viewBox='-7 -7 78 86' width='{$size}' height='{$h}' aria-hidden='true'>{$ring}{$bare}</svg>";
        }
        [$back, $front] = gang_grade_art($grade, $field, $mark);
        [$w, $h] = [(int)round($size * 1.2), (int)round($size * 1.3)];
        return "<svg class='crest crest-{$grade}' viewBox='-19 -20 102 110' width='{$w}' height='{$h}' aria-hidden='true'>{$back}{$ring}{$bare}{$front}</svg>";
    }
    return "<svg class='crest' viewBox='0 0 64 72' width='{$size}' height='{$h}' aria-hidden='true'>" . gang_crest_shield($gang, $name, $tag, $size, $field, $mark, $p) . '</svg>';
}

/** The shield itself, on a field of 64 by 72. */
function gang_crest_shield(int $gang, string $name, string $tag, int $size, string $field, string $mark, ?array $p): string
{
    $words = "<text x='32' y='43' text-anchor='middle' font-family='Big Shoulders,Arial Narrow,Impact,sans-serif' font-weight='900' font-size='27' fill='" . ($p === null ? '#F6F1E4' : $mark) . "'>" . gang_letters($name, $tag) . '</text>';
    if ($p !== null) {
        $charge = MCC_EMBLEM_CHARGES[$p[3]][1];
        return "<path d='" . MCC_EMBLEM_SHAPES[$p[0]][1] . "' fill='{$field}' stroke='{$mark}' stroke-width='3'/>" . ($charge === '' ? $words : "<path d='{$charge}' fill='{$mark}' fill-rule='evenodd'/>");
    }
    $r = art_random($gang * 7919 + 13);
    $r(0, 7);
    $pattern = ['M6 34L32 16L58 34V46L32 28L6 46Z', 'M6 8L16 6L56 52L44 60Z', 'M26 0H38V72H26Z', 'M6 30H58V42H6Z', 'M32 0H60V34H32ZM4 34H32V72H4Z', 'M6 6H58V20H6Z'][$r(0, 5)];
    $shield = MCC_EMBLEM_SHAPES['shield'][1];
    $id = 'crest' . $gang . '-' . $size;
    return "<clipPath id='{$id}'><path d='{$shield}'/></clipPath>
<g clip-path='url(#{$id})'><path fill='{$field}' d='M0 0H64V72H0Z'/><path fill='{$mark}' opacity='.34' d='{$pattern}'/></g>
<path d='{$shield}' fill='none' stroke='{$mark}' stroke-width='3'/>{$words}";
}

/* ---- the building ---- */

/**
 * What stands in a room, back to front: [from which level, drawing]. A room is 154 wide and 84 high with its floor at the
 * bottom; the training floor is 316 wide. MARK stands for the gang's lighter colour, FIELD for its darker one.
 */
function hq_props(string $room): array
{
    return [
        'garage' => [
            [2, "<path d='M8 22H60V46H8Z' fill='#4A3B2A'/><path d='M14 27V38M20 27V42M26 27L31 40M38 28H46M42 28V41M52 27V36' stroke='#C9C2B0' stroke-width='2.500' stroke-linecap='round'/>"],
            [5, "<path d='M66 62L74 46H112L121 62V76H62V64Z' fill='#2A3A44'/><path d='M78 50H91V60H72ZM95 50H109L115 60H95Z' fill='#9FB6BF'/>"],
            [1, "<path d='M14 66L27 48H72L86 62L98 65V78H10V68Z' fill='FIELD'/><path d='M31 52H47V62H24ZM51 52H70L79 62H51Z' fill='#BFD0D2'/><path d='M88 67H97V71H88Z' fill='#F4DC8C'/><circle cx='29' cy='78' r='6.500' fill='#111'/><circle cx='78' cy='78' r='6.500' fill='#111'/><circle cx='29' cy='78' r='2.500' fill='#8A867C'/><circle cx='78' cy='78' r='2.500' fill='#8A867C'/>"],
            [3, "<g fill='#17171A' stroke='#4D4A46' stroke-width='1.500'><rect x='126' y='74' width='24' height='10' rx='4'/><rect x='127' y='64' width='24' height='10' rx='4'/><rect x='125' y='54' width='24' height='10' rx='4'/></g>"],
            [4, "<path d='M104 50H118V84H104Z' fill='#B8413B'/><path d='M106 54H116V62H106Z' fill='#F1EDE2'/><path d='M104 50Q111 41 118 50' fill='MARK'/><path d='M118 58Q125 60 122 74' stroke='#111' stroke-width='2.500' fill='none'/>"],
        ],
        'bar' => [
            [2, "<path d='M84 24H146V27H84ZM84 40H146V43H84Z' fill='#6B4A2A'/><g fill='#8FB98A'><path d='M88 14h4v10h-4zM104 13h4v11h-4zM128 14h4v10h-4zM96 30h4v10h-4zM120 30h4v10h-4z'/></g><g fill='MARK'><path d='M96 15h4v9h-4zM112 15h5v9h-5zM136 13h4v11h-4zM88 31h5v9h-5zM106 31h4v9h-4zM134 31h5v9h-5z'/></g>"],
            [1, "<path d='M78 54H150V59H78Z' fill='#A87B45'/><path d='M81 59H148V84H81Z' fill='#5B3B20'/><path d='M86 63H100V80H86ZM104 63H122V80H104ZM126 63H143V80H126Z' fill='#6E4928'/><g stroke='#8A867C' stroke-width='2.500'><path d='M70 66V84M62 66H78'/></g>"],
            [3, "<g fill='#241A18'><path d='M8 48H48V84H8Z'/><path d='M4 58H48V64H4Z' fill='#3E2C26'/></g><path d='M6 60H44V62H6Z' fill='#F1EDE2'/><path d='M14 52H32V57H14Z' fill='#EFE7CF'/>"],
            [4, "<circle cx='28' cy='24' r='9' fill='#D9D4C4'/><path d='M28 6V15' stroke='#8A867C' stroke-width='1.500'/><path d='M20 21H36M19 26H37M24 16V32M32 16V32' stroke='#8A867C'/>"],
            [5, "<path d='M52 12H76V38H52Z' fill='MARK'/><path d='M55 15H73V35H55Z' fill='FIELD'/><circle cx='64' cy='23' r='4' fill='#E8C7A2'/><path d='M57 35Q64 25 71 35Z' fill='#1A1410'/>"],
        ],
        'armoury' => [
            [1, "<path d='M8 20H66V84H8Z' fill='#2B2E33'/><g stroke='#A9A498' stroke-width='3' stroke-linecap='round'><path d='M17 30V70M29 30V70M41 30V70'/></g><path d='M14 56H20V72H14ZM26 56H32V72H26ZM38 56H44V72H38Z' fill='#7A5230'/>"],
            [2, "<path d='M76 62H112V84H76Z' fill='#5E4A2C'/><path d='M76 70H112M94 62V84' stroke='#3C2F1B' stroke-width='2'/><path d='M80 52H108V62H80Z' fill='#6E5835'/>"],
            [3, "<path d='M118 24H146V60H118Z' fill='#3A3D45'/><path d='M122 28L132 25L142 28V46Q132 56 122 46Z' fill='#8E979B'/><path d='M132 26V51' stroke='#5C6468' stroke-width='2'/>"],
            [4, "<path d='M76 18H110V44H76Z' fill='#4A3B2A'/><path d='M80 26H98L98 30H90L88 37H83L85 30H80ZM100 34H108' fill='#C9C2B0' stroke='#C9C2B0'/>"],
            [5, "<g stroke='MARK' stroke-width='1.500'><path d='M8 20V84M16 20V84M24 20V84M32 20V84M40 20V84M48 20V84M57 20V84M66 20V84M8 20H66M8 51H66'/></g><rect x='118' y='66' width='28' height='18' fill='MARK'/><path d='M128 74H136' stroke='#181204' stroke-width='3'/>"],
        ],
        'infirmary' => [
            [1, "<path d='M10 62H72V68H10Z' fill='#E6E1D3'/><path d='M10 52V84M72 58V84' stroke='#A9A498' stroke-width='3'/><path d='M12 56H28V62H12Z' fill='#F6F2E6'/><path d='M36 57H72V63H36Z' fill='FIELD'/>"],
            [2, "<path d='M112 20H146V56H112Z' fill='#E6E1D3'/><path d='M125 26H133V34H141V42H133V50H125V42H117V34H125Z' fill='#B8413B'/>"],
            [3, "<path d='M84 26V84M78 84H90M84 28H94' stroke='#A9A498' stroke-width='2.500'/><path d='M90 28H98V42Q94 46 90 42Z' fill='#C7DCE2'/><path d='M94 45Q92 58 74 58' stroke='#C7DCE2' stroke-width='1.500' fill='none'/>"],
            [4, "<path d='M108 64H148V84H108Z' fill='#6F7B7C'/><path d='M108 74H148M128 64V84' stroke='#4B5556' stroke-width='2'/><path d='M113 56H118V64H113ZM122 58H129V64H122ZM134 54H140V64H134Z' fill='MARK'/>"],
            [5, "<path d='M42 6V16' stroke='#A9A498' stroke-width='3'/><path d='M24 26Q42 8 60 26Z' fill='#D9D4C4'/><path d='M26 26H58L66 52H18Z' fill='#F4EBC4' opacity='.28'/>"],
        ],
        'counting' => [
            [1, "<path d='M14 60H88V65H14Z' fill='#8A6236'/><path d='M18 65H24V84H18ZM78 65H84V84H78Z' fill='#6B4A2A'/><path d='M30 54H46V60H30Z' fill='#7FA37C'/><path d='M32 50H48V54H32Z' fill='#94B690'/>"],
            [2, "<path d='M56 48H72V60H56Z' fill='#1B1B1F'/><path d='M59 44H69V48H59Z' fill='#4D4A46'/><path d='M72 52L78 46' stroke='#A9A498' stroke-width='2.500'/><circle cx='79' cy='45' r='2.500' fill='#B8413B'/>"],
            [3, "<path d='M102 38H148V84H102Z' fill='#4A4F55'/><path d='M106 42H144V80H106Z' fill='#5C6268'/><circle cx='125' cy='61' r='9' fill='#2B2E33'/><path d='M125 54V68M118 61H132' stroke='MARK' stroke-width='2.500'/>"],
            [4, "<path d='M10 18H92V21H10ZM10 34H92V37H10Z' fill='#6B4A2A'/><g fill='#8C4A3C'><path d='M14 7h6v11h-6zM28 7h6v11h-6zM50 7h6v11h-6zM20 24h6v10h-6zM60 24h6v10h-6z'/></g><g fill='#D8CDA8'><path d='M21 8h5v10h-5zM36 8h6v10h-6zM58 8h7v10h-7zM30 25h5v9h-5zM70 25h6v9h-6z'/></g>"],
            [5, "<g fill='MARK' stroke='#6B4A22'><path d='M110 32H122V38H110ZM124 32H136V38H124ZM117 26H129V32H117Z'/></g>"],
        ],
        'war' => [
            [2, "<path d='M20 14H94V48H20Z' fill='#D8CDA8'/><path d='M22 30Q40 20 56 32T92 26M40 16V46M70 16V46' stroke='#8C7F5C' stroke-width='1.500' fill='none'/><path d='M34 24l5 5m0-5l-5 5M78 35l5 5m0-5l-5 5' stroke='#B8413B' stroke-width='2'/>"],
            [1, "<path d='M14 62H108V68H14Z' fill='#7A5230'/><path d='M22 68H28V84H22ZM94 68H100V84H94Z' fill='#5B3B20'/><path d='M34 58H54V62H34Z' fill='#EFE7CF'/>"],
            [3, "<path d='M118 58H146V84H118Z' fill='#3A3D45'/><path d='M122 63H142M122 71H142M122 79H142' stroke='#1B1B1F' stroke-width='2'/><path d='M124 50H138V56H124Z' fill='#111'/><path d='M122 47Q131 42 140 47' stroke='#111' stroke-width='4' fill='none'/>"],
            [4, "<path d='M60 4V10M42 10H78L84 18H36Z' stroke='#8A867C' fill='#2F5140'/><path d='M36 18H84L98 58H24Z' fill='#F4DC8C' opacity='.2'/>"],
            [5, "<path d='M112 12H146V42L129 35L112 42Z' fill='FIELD' stroke='MARK' stroke-width='2'/><path d='M122 18L136 30M136 18L122 30' stroke='MARK' stroke-width='3'/><path d='M62 52V62M62 52H72V57H62' stroke='#B8413B' fill='#B8413B'/>"],
        ],
        'training' => [
            [2, "<path d='M10 74H64V80H10Z' fill='#3A3D45'/><path d='M14 62V84M60 62V84' stroke='#8A867C' stroke-width='3'/><path d='M8 60H66' stroke='#C9C2B0' stroke-width='3'/><path d='M10 51H16V69H10ZM58 51H64V69H58Z' fill='#17171A'/>"],
            [1, "<path d='M92 0V18' stroke='#8A867C' stroke-width='2'/><path d='M83 18H101V58Q92 64 83 58Z' fill='#7A3B2A'/><path d='M83 26H101M83 50H101' stroke='#4C2217' stroke-width='2'/>"],
            [3, "<path d='M128 72H238V84H128Z' fill='#D8CDA8'/><path d='M128 78H238V84H128Z' fill='FIELD'/><path d='M132 36V72M234 36V72' stroke='#C9C2B0' stroke-width='4'/><path d='M132 42H234M132 52H234M132 62H234' stroke='MARK' stroke-width='1.800'/>"],
            [4, "<path d='M250 14H306V54H250Z' fill='#8E979B'/><path d='M254 18H302V50H254Z' fill='#AEBABD'/><path d='M262 48L276 20M272 48L286 20' stroke='#C9D3D5' stroke-width='3'/>"],
            [5, "<path d='M256 68H306V84H256Z' fill='#5B3B20'/><path d='M262 58H268L267 68H263ZM276 54H284L282 68H278ZM293 59H299L298 68H294Z' fill='MARK'/><path d='M170 8H196V26H170Z' fill='#17171A'/><circle cx='183' cy='17' r='6' fill='MARK'/>"],
        ],
        'tower' => [
            [1, "<path d='M22 52H42V84H22Z' fill='#5B3B20'/><path d='M20 48H44V53H20Z' fill='#7A5230'/>"],
            [2, "<path d='M60 40L92 32V40L60 47Z' fill='#17171A'/><path d='M74 44L66 84M76 44L86 84M75 44V84' stroke='#8A867C' stroke-width='2.500'/>"],
            [3, "<path d='M110 56H134V84H110Z' fill='#3A3D45'/><circle cx='122' cy='66' r='5' fill='#8E979B'/><path d='M130 56V30' stroke='#8A867C' stroke-width='2'/>"],
            [4, "<path d='M104 18H142V30H104Z' fill='#D8CDA8'/><path d='M108 22H138M108 26H130' stroke='#8C7F5C'/>"],
            [5, "<path d='M12 12H30V30H12Z' fill='#17171A'/><path d='M21 14V21L26 24' stroke='MARK' stroke-width='2' fill='none'/><path d='M46 14H94V24H46Z' fill='MARK'/>"],
        ],
    ][$room] ?? [];
}

/** Somebody standing about, feet at 0,0. */
function hq_person(int $seed, string $mark): string
{
    $r = art_random($seed * 31 + 5);
    $coat = ['#1B1A1E', '#26222A', '#1F2629', '#2B2320'][$r(0, 3)];
    $hat = $r(0, 2) > 0 ? "<path d='M-7 -41H7V-39H-7ZM-4.500 -46H4.500V-41H-4.500Z' fill='{$coat}'/><path d='M-4.500 -42.500H4.500V-41H-4.500Z' fill='{$mark}'/>" : "<path d='M-4.500 -38Q-5 -45 0 -45T4.500 -38Z' fill='#3B2A1E'/>";
    return "<path d='M-6 0L-5 -14H5L6 0H1.500L0 -10L-1.500 0Z' fill='#0F0F12'/><path d='M-8 -12L-6.500 -29Q0 -34 6.500 -29L8 -12Z' fill='{$coat}'/><circle cx='0' cy='-36' r='4.500' fill='" . ['#D9A97E', '#8C5B3C', '#E8C7A2', '#6A4430'][$r(0, 3)] . "'/>{$hat}";
}

/**
 * The headquarters in section. $rooms is every room => its level, $works from hq_works(), $here the numbers of the
 * members about now, $href what each room links to (its key goes on the end). It starts as a ground floor and a shell, and
 * the training floor and the watchtower are only there once somebody has built them.
 */
function hq_building(array $g, array $rooms, ?array $works, array $here, string $href): string
{
    [$field, $mark] = gang_colours((int)$g['gangID']);
    $name = gang_plain($g['gangNAME']);
    $r = art_random((int)$g['gangID'] * 97 + 3);
    // the street behind
    $back = '';
    for ($x = -10; $x < 420; $x += $w) {
        $w = $r(44, 74);
        $top = $r(150, 330);
        $back .= "<path d='M{$x} {$top}h{$w}V540h-{$w}z' fill='#17171C'/>";
        for ($i = 0; $i < 4; $i++) {
            $back .= "<path d='M" . ($x + $r(6, $w - 12)) . ' ' . $r($top + 10, 500) . "h5v8h-5z' fill='#5C4B27'/>";
        }
    }
    $third = $rooms['training'] > 0;
    $fourth = $rooms['tower'] > 0;
    $roof = $third ? 168 : 258;
    $o = "<svg class='hq' viewBox='0 0 420 560' role='group' aria-label='Headquarters of " . e($name) . "'><path d='M0 0H420V560H0Z' fill='#0E0E12'/><circle cx='352' cy='52' r='20' fill='#D8D2BC'/>{$back}";
    $face = "<path d='M34 {$roof}H386V540H34Z' fill='{$field}'/>";
    $bricks = '';
    for ($y = $roof + 12; $y < 536; $y += 18) {
        $bricks .= "M36 {$y}h8M376 {$y}h8M206 " . ($y + 6) . 'h8';
    }
    $o .= $face . "<path d='{$bricks}' stroke='#000' stroke-opacity='.3' stroke-width='2'/><path d='M26 " . ($roof - 8) . "H394V{$roof}H26Z' fill='{$mark}'/>";
    if (!$third) {
        // room to grow: the frame of the floor that is not there yet, and a hoarding with the name
        $o .= "<g stroke='#4D4A46' stroke-width='3' fill='none'><path d='M60 250V176M360 250V176M210 250V176M60 178H360M60 214H360'/><path d='M60 250L135 178M360 250L285 178' stroke-width='1.500'/></g>";
    }
    if (!$fourth) {
        $o .= "<path d='M80 " . ($roof - 8) . 'v-22h20v22M96 ' . ($roof - 30) . "h-20' fill='#2B2A2E' stroke='#3B3A3C' stroke-width='3'/>";
    } else {
        $o .= "<path d='M128 160V72L210 34L292 72V160Z' fill='{$field}'/><path d='M118 74L210 30L302 74' stroke='{$mark}' stroke-width='6' fill='none'/><path d='M210 30V6' stroke='#8A867C' stroke-width='3'/><path d='M210 8L240 14L210 21Z' fill='{$mark}'/>" . ($third ? '' : "<path d='M140 160V250M280 160V250M140 160L280 250M280 160L140 250' stroke='#6B4A2A' stroke-width='5'/>");
    }
    $places = [];
    foreach (MCC_HQ_ROOMS as $key => [$title, , , $floor, $side]) {
        $level = $rooms[$key];
        [$x, $y, $w] = match ($floor) {
            3 => [52, 176, 316], 4 => [133, 72, 154],
            default => [$side === 0 ? 48 : 218, 448 - 90 * $floor, 154],
        };
        $on = ($works['room'] ?? '') === $key;
        $what = $level > 0 ? "level {$level}" : 'not built';
        $o .= "<a href='{$href}{$key}' class='hq-room' aria-label='{$title}, {$what}" . ($on ? ', the builders are in' : '') . "'><g transform='translate({$x} {$y})'>";
        if ($level === 0) {
            $shell = $floor < 3;
            $o .= $shell ? "<path d='M0 0H{$w}V84H0Z' fill='#141317'/><g fill='#57412A'><path d='M" . ($w / 2 - 50) . " 30L" . ($w / 2 + 48) . " 24V34L" . ($w / 2 - 50) . " 40Z'/><path d='M" . ($w / 2 - 46) . " 50L" . ($w / 2 + 50) . " 58V68L" . ($w / 2 - 46) . " 60Z'/></g>" : "<path d='M0 0H{$w}V84H0Z' fill='#000' fill-opacity='.01'/>";
        } else {
            $wall = ['#3A3129', '#443829', '#4F402C', '#5B4930', '#675234'][$level - 1];
            $o .= "<path d='M0 0H{$w}V84H0Z' fill='{$wall}'/><path d='M0 78H{$w}V84H0Z' fill='#241C15'/>";
            foreach (hq_props($key) as [$from, $svg]) {
                $o .= $from <= $level ? strtr($svg, ['MARK' => $mark, 'FIELD' => $field === '#1C1B1E' ? '#3A3D45' : $field]) : '';
            }
            array_push($places, [$x + (int)($w * .46), $y + 83], [$x + (int)($w * .7), $y + 83]);
        }
        if ($on) {
            $need = max(1, (int)$works['shifts_need'] + 1);
            $done = min(1, ((int)$works['shifts'] + min(1, (int)$works['goods'] / max(1, (int)$works['goods_need']))) / $need);
            $o .= "<g stroke='#C9A24B' stroke-width='3' fill='none'><path d='M6 84V8M" . ($w - 6) . ' 84V8M6 34H' . ($w - 6) . 'M6 60H' . ($w - 6) . "'/></g><path d='M0 78H{$w}V84H0Z' fill='#111'/><path d='M0 78H" . round($w * $done, 1) . "V84H0Z' fill='#E3B53A'/>";
        }
        $wide = strlen($title) * 6.5 + 12;
        $o .= "<path d='M0 0H" . ($wide + ($level > 0 ? 40 : 0)) . "V18H0Z' fill='#0B0B0D' fill-opacity='.82'/><text x='6' y='13.500'>{$title}</text>";
        for ($i = 0; $level > 0 && $i < 5; $i++) {
            $o .= "<path d='M" . ($wide + $i * 7) . " 6h5v7h-5z' fill='" . ($i < $level ? '#E3B53A' : '#4D4A46') . "'/>";
        }
        $o .= '<rect class=\'hq-edge' . ($level === 0 && $floor > 2 ? ' none' : '') . '\' width=\'' . $w . "' height='84' fill='none'/></g></a>";
    }
    foreach (array_slice(array_values($here), 0, 10) as $i => $id) {
        [$x, $y] = $places[$i] ?? [44 + 34 * ($i - count($places)), 548];
        $o .= "<g transform='translate({$x} {$y})' aria-hidden='true'>" . hq_person($id, $mark) . '</g>';
    }
    return $o . "<path d='M0 536H420V560H0Z' fill='#232327'/><path d='M0 536H420V540H0Z' fill='#3B3A3C'/><path d='M203 462H217V536H203Z' fill='#120F0D'/><path d='M200 456H220V462H200Z' fill='{$mark}'/></svg>";
}

/* ---- the map of a war ---- */

/** Every city as a stop on the line, with what each side has scored there. $scores: city => ['us', 'them']. $names: city => name. */
function gang_war_map(array $names, array $scores): string
{
    $n = max(1, count($names));
    $per = $n > 8 ? 6 : max(3, $n);
    $rows = (int)ceil($n / $per);
    $h = 10 + 130 * $rows;
    $at = [];
    $i = 0;
    foreach ($names as $id => $name) {
        $row = intdiv($i, $per);
        $col = $row % 2 === 0 ? $i % $per : $per - 1 - $i % $per;
        $at[$id] = [round(720 / $per * ($col + .5)), 70 + 130 * $row + ($col % 2 === 0 ? -14 : 22)];
        $i++;
    }
    $line = 'M' . implode('L', array_map(fn (array $p): string => implode(' ', $p), $at));
    $o = "<svg class='yg-map' viewBox='0 0 720 {$h}' role='img' aria-label='Points in each city'><path d='{$line}' fill='none' stroke='#3B3A3C' stroke-width='10' stroke-linejoin='round'/><path d='{$line}' fill='none' stroke='#0B0B0D' stroke-width='3' stroke-dasharray='10 8'/>";
    foreach ($at as $id => [$x, $y]) {
        [$us, $them] = [$scores[$id]['us'] ?? 0, $scores[$id]['them'] ?? 0];
        $r = $us + $them === 0 ? 11 : min(30, 15 + (int)sqrt($us + $them) * 2);
        $o .= "<circle cx='{$x}' cy='{$y}' r='{$r}' fill='" . ($us > $them ? '#E3B53A' : ($them > $us ? '#8A3A36' : '#2E2E33')) . "' stroke='" . ($them > $us ? '#EF6A62' : '#6F6B62') . "' stroke-width='2.500'/>"
            . ($us + $them > 0 ? "<text class='n' x='{$x}' y='" . ($y + 5) . "' fill='" . ($us > $them ? '#181204' : '#fff') . "'>{$us}:{$them}</text>" : '') . "<text x='{$x}' y='" . ($y + $r + 18) . "'>" . e($names[$id]) . '</text>';
    }
    return $o . '</svg>';
}
