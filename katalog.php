<?php 
// nechcu XSS!!!!!!!!!!!!!!!!!!!!!
 function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
$povoleneKategorie = [
    'maturitní blbost',
    'lowkey gay',
    'vizuální novela',
    'manga',
    'román',
];
$knihy = [
    [
        'nazev'     => 'Kafka on the shore',
        'autor'     => 'Haruki Murakami',
        'rok'       => 2002,
        'kategorie' => 'román',
    ],
    [
        'nazev'     => 'Afterdark',
        'autor'     => 'Haruki Murakami',
        'rok'       => 2004,
        'kategorie' => 'román',
    ],
    [
        'nazev'     => 'Farma zvířat',
        'autor'     => 'George Orwell',
        'rok'       => 1945,
        'kategorie' => 'maturitní blbost',
    ],
    [
        'nazev'     => 'Grandmaster of demonic cultivation',
        'autor'     => 'Mo Xiang Tong Xiu',
        'rok'       => 2021,
        'kategorie' => 'lowkey gay',
    ],
    [
        'nazev'     => 'Wonderful Everyday: Down the rabbit hole',
        'autor'     => 'KeroQ',
        'rok'       => 2017,
        'kategorie' => 'vizuální novela',
    ],
    [
        'nazev'     => 'Kishin houkou Demonbane',
        'autor'     => 'Nitroplus',
        'rok'       => 2004,
        'kategorie' => 'vizuální novela',
    ],
    [
        'nazev'     => 'Shugo Chara!',
        'autor'     => 'Peach-Pit'
        'rok'       => 2006,
        'kategorie' => 'manga',
    ],
];

$aktualniRok = (int) date('Y');
$chybyPost   = [];
$chybyGet    = [];
$uspechZprava = '';

$novaKniha = [
    'nazev'     => '',
    'autor'     => '',
    'rok'       => '',
    'kategorie' => '',
];
// nova polozka - posticek
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nazev     = isset($_POST['nazev']) && is_string($_POST['nazev']) ? trim($_POST['nazev']) : '';
    $autor     = isset($_POST['autor']) && is_string($_POST['autor']) ? trim($_POST['autor']) : '';
    $rokRaw    = isset($_POST['rok']) && is_string($_POST['rok']) ? trim($_POST['rok']) : '';
    $kategorie = isset($_POST['kategorie']) && is_string($_POST['kategorie']) ? trim($_POST['kategorie']) : '';

    $novaKniha = [
        'nazev'     => $nazev,
        'autor'     => $autor,
        'rok'       => $rokRaw,
        'kategorie' => $kategorie,
    ];
// validace nazvu jestli neni podezrely
    $delkaNazvu = mb_strlen($nazev, 'UTF-8');
    if ($delkaNazvu < 2 || $delkaNazvu > 100) {
        $chybyPost[] = 'Podezřelý název knihy?? Musí mít délku 2 až 100 znaků.';
    }
    // podezrely autor check
    $delkaAutora = mb_strlen($autor, 'UTF-8');
    if ($delkaAutora < 2 || $delkaAutora > 80) {
        $chybyPost[] = 'Jméno autora zní podezřele. Musí mít délku 2 až 80 znaků. (jinak mi najdětě kdo má jako jméno 1 písmeno.)';
    }
    // podezrely rok
    $rok = filter_var($rokRaw, FILTER_VALIDATE_INT);
    if ($rok === false || $rok < 1450 || $rok > $aktualniRok) {
        $chybyPost[] = "Rok vydání je podezřelý. Musí být celé číslo mezi 1450 a {$aktualniRok}.";
    }
    // podezrela kategorie
    if (!in_array($kategorie, $povoleneKategorie, true)) {
        $chybyPost[] = 'Tato kategorie zní podezřele, nic takového nečtu. Vyberte platnou kategorii ze seznamu.';
    }
    // pridani veci pokud nic neni podezrele
    if (empty($chybyPost)) {
        $knihy[] = [
            'nazev'     => $nazev,
            'autor'     => $autor,
            'rok'       => $rok,
            'kategorie' => $kategorie,
        ];

        $uspechZprava = 'Kniha byla úspěšně přidána do aktuálního výpisu. (Ale je asi špatná, protože jsem ji nečetla.)';
$novaKniha = [
            'nazev'     => '',
            'autor'     => '',
            'rok'       => '',
            'kategorie' => '',
        ];
    }
}
// hledani s getickem
$hledat = isset($_GET['hledat']) && is_string($_GET['hledat']) ? trim($_GET['hledat']) : '';
$vybranaKategorie = isset($_GET['kategorie']) && is_string($_GET['kategorie']) ? trim($_GET['kategorie']) : '';

if (mb_strlen($hledat, 'UTF-8') > 100) {
    $chybyGet[] = 'Hledaný výraz může mít maximálně 100 znaků. Víc fakt nechcu';
    $hledat = '';
}

if ($vybranaKategorie !== '' && !in_array($vybranaKategorie, $povoleneKategorie, true)) {
    $chybyGet[] = 'Zadaná kategorie ve filtru neexistuje. Nelíbí se mi to.';
    $vybranaKategorie = '';
}

$filtrovaneKnihy = array_filter($knihy, function (array $kniha) use ($hledat, $vybranaKategorie): bool {
    // HLEDANICKO HAHAHA HAYSTACK A NEEDLE ifrzšgfzuewibfhkčhšíub finding needle in a haystack roblos
    if ($hledat !== '') {
        $shodaNazev = mb_stripos($kniha['nazev'], $hledat, 0, 'UTF-8') !== false;
        $shodaAutor = mb_stripos($kniha['autor'], $hledat, 0, 'UTF-8') !== false;

        if (!$shodaNazev && !$shodaAutor) {
            return false;
        }
    }
    if ($vybranaKategorie !== '' && $kniha['kategorie'] !== $vybranaKategorie) {
        return false;
    }

    return true;
});
$aktualniSkript = e($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog knih</title>
    <style>
table {
  font-family: Arial, Helvetica, sans-serif;
  border-collapse: collapse;
  width: 100%;
}

td, th {
  border: 1px solid #ddd;
  padding: 8px;
}

tr:nth-child(even){background-color: #f2f2f2;}

tr:hover {background-color: #ddd;}

th {
  padding-top: 12px;
  padding-bottom: 12px;
  text-align: left;
  background-color: #ffc0cb;
  color: white;
}
</style>
</head>
<body>
    <h1>Katalog knih (akorát jsou to věci co jsem JÁ Četla)</h1>
    <form method="get" action="<?= $aktualniSkript ?>">
    <div class="form-row">
        <div class="field">
            <label for="hledat">Hledat (název nebo autor)</label>
            <input
                type="text"
                id="hledat"
                name="hledat"
                maxlength="100"
                placeholder="Např. Murakami"
                value="<?= e($hledat) ?>"
            >
        </div>

        <div class="field">
            <label for="filtr-kategorie">Kategorie</label>
            <select id="filtr-kategorie" name="kategorie">
                <option value="">-- Všechny kategorie --</option>
                <?php foreach ($povoleneKategorie as $kat): ?>
                    <option value="<?= e($kat) ?>" <?= $vybranaKategorie === $kat ? 'selected' : '' ?>>
                        <?= e($kat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <button type="submit">Filtrovat</button>
            <a class="reset-link" href="<?= $aktualniSkript ?>">Zrušit filtr</a>
        </div>
    </div>
    <?php if (!empty($chybyGet)): ?>
    <div class="alert-error">
        <ul>
            <?php foreach ($chybyGet as $chyba): ?>
                <li><?= e($chyba) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<?php if (empty($filtrovaneKnihy)): ?>
    <p>Zadaným podmínkám neodpovídá žádná kniha. Fuj??</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Název</th>
                <th>Autor</th>
                <th>Rok vydání</th>
                <th>Kategorie</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($filtrovaneKnihy as $kniha): ?>
                <tr>
                    <td><?= e($kniha['nazev']) ?></td>
                    <td><?= e($kniha['autor']) ?></td>
                    <td><?= (int) $kniha['rok'] ?></td>
                    <td><?= e($kniha['kategorie']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</form>
<h2>Přidat novou knihu</h2>

<?php if ($uspechZprava !== ''): ?>
    <div class="alert-success"><?= e($uspechZprava) ?></div>
<?php endif; ?>

<?php if (!empty($chybyPost)): ?>
    <div class="alert-error">
        <strong>Formulář obsahuje chyby:</strong>
        <ul>
            <?php foreach ($chybyPost as $chyba): ?>
                <li><?= e($chyba) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<form method="post" action="<?= $aktualniSkript ?>">
    <div class="form-row">
        <div class="field">
            <label for="nazev">Název knihy *</label>
            <input
                type="text"
                id="nazev"
                name="nazev"
                required
                minlength="2"
                maxlength="100"
                value="<?= e($novaKniha['nazev']) ?>"
            >
        </div>

        <div class="field">
            <label for="autor">Autor *</label>
            <input
                type="text"
                id="autor"
                name="autor"
                required
                minlength="2"
                maxlength="80"
                value="<?= e($novaKniha['autor']) ?>"
            >
        </div>

        <div class="field">
            <label for="rok">Rok vydání *</label>
            <input
                type="number"
                id="rok"
                name="rok"
                required
                min="1450"
                max="<?= $aktualniRok ?>"
                value="<?= e($novaKniha['rok']) ?>"
            >
        </div>

        <div class="field">
            <label for="nova-kategorie">Kategorie *</label>
            <select id="nova-kategorie" name="kategorie" required>
                <option value="">-- Vyberte kategorii --</option>
                <?php foreach ($povoleneKategorie as $kat): ?>
                    <option value="<?= e($kat) ?>" <?= $novaKniha['kategorie'] === $kat ? 'selected' : '' ?>>
                        <?= e($kat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <button type="submit">Přidat knihu</button>
        </div>
    </div>
</form>
</body>
</html>