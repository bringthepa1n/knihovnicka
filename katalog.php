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
        'autor'     => 'Peach-Pit',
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
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #ffeef4;
            color: #3d2430;
            margin: 0;
            padding: 25px 15px; /*css je full ai tim se netajim*/
        }

        .container {
            max-width: 980px;
            margin: 0 auto;
            background-color: #ffffff;
            border: 2px solid #f4a4c0;
            border-radius: 12px;
            padding: 25px 30px;
            box-shadow: 5px 5px 0px #f7c5d8;
        }

        .hlavicka {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            border-bottom: 2px dashed #f7b8d0;
            padding-bottom: 15px;
            margin-bottom: 22px;
        }

        h1 {
            color: #c93b76;
            font-size: 1.75rem;
            margin: 0;
        }

        .nico-img {
            width: 95px;
            height: 95px;
            object-fit: cover;
            border-radius: 12px;
            border: 2px solid #ff8fb8;
            background-color: #ffe4ee;
            flex-shrink: 0;
        }

        h2 {
            color: #c93b76;
            font-size: 1.35rem;
            margin-top: 32px;
            margin-bottom: 14px;
            padding-bottom: 6px;
            border-bottom: 2px dashed #f7b8d0;
        }

        .sekce-form {
            background-color: #fff7fa;
            border: 1px solid #f6c2d6;
            border-radius: 8px;
            padding: 16px 18px;
            margin-bottom: 22px;
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            align-items: flex-end;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 5px;
            flex: 1 1 180px;
        }

        .field label {
            font-size: 0.9rem;
            font-weight: 600;
            color: #7d3554;
        }

        input[type="text"],
        input[type="number"],
        select {
            width: 100%;
            height: 36px;
            padding: 6px 10px;
            border: 1px solid #e89ab8;
            border-radius: 6px;
            background-color: #ffffff;
            color: #3d2430;
            font-family: inherit;
            font-size: 0.95rem;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: #d94682;
            box-shadow: 0 0 0 2px #ffd6e6;
        }

        .form-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        button {
            height: 36px;
            padding: 0 18px;
            background-color: #ff7eb3;
            color: #ffffff;
            border: 1px solid #e65c94;
            border-radius: 6px;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
        }

        button:hover {
            background-color: #f2639d;
        }

        .reset-link {
            display: inline-flex;
            align-items: center;
            height: 36px;
            padding: 0 12px;
            color: #b8376c;
            background-color: #ffe3ee;
            border: 1px solid #f2b1ca;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .reset-link:hover {
            background-color: #ffd1e3;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 10px;
            background-color: #ffffff;
        }

        td, th {
            border: 1px solid #f4c6d7;
            padding: 10px 12px;
        }

        th {
            padding-top: 12px;
            padding-bottom: 12px;
            text-align: left;
            background-color: #ff8fb8;
            color: #ffffff;
            font-weight: 600;
        }

        tr:nth-child(even) {
            background-color: #fff5f9;
        }

        tr:hover {
            background-color: #ffe3ee;
        }

        .alert-error {
            background-color: #ffe6ec;
            border: 1px solid #f09bb0;
            border-left: 4px solid #d9386a;
            color: #8f1d42;
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .alert-error ul {
            margin: 5px 0 0 18px;
            padding: 0;
        }

        .alert-success {
            background-color: #e9f9f0;
            border: 1px solid #9fd9b8;
            border-left: 4px solid #3ea36b;
            color: #1f633e;
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-weight: 500;
        }

        .prazdno {
            padding: 14px;
            background-color: #fff5f9;
            border: 1px dashed #e89ab8;
            border-radius: 6px;
            color: #8f3b5e;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="hlavicka">
        <h1>Katalog knih (akorát jsou to věci co jsem JÁ Četla)</h1>
    </div>

    <div class="sekce-form">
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

                <div class="form-actions">
                    <button type="submit">Filtrovat</button>
                    <a class="reset-link" href="<?= $aktualniSkript ?>">Zrušit filtr</a>
                </div>
            </div>
        </form>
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
        <p class="prazdno">Zadaným podmínkám neodpovídá žádná kniha. Fuj??</p>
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

    <div class="sekce-form">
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

                <div class="form-actions">
                    <button type="submit">Přidat knihu</button>
                </div>
            </div>
        </form>
    </div>
</div>
</body>
</html>
