<?php
declare(strict_types=1);
function crear_inicial(PDO $db): void {
    $db->exec("CREATE TABLE ajustes(clave TEXT PRIMARY KEY, valor TEXT NOT NULL);
    CREATE TABLE discos(id INTEGER PRIMARY KEY, titulo TEXT NOT NULL, tipo TEXT NOT NULL, anio TEXT NOT NULL DEFAULT '', portada TEXT NOT NULL DEFAULT '',
      apple TEXT NOT NULL DEFAULT '', deezer TEXT NOT NULL DEFAULT '', spotify TEXT NOT NULL DEFAULT '', orden INTEGER NOT NULL, visible INTEGER NOT NULL DEFAULT 1);
    CREATE TABLE canciones(id INTEGER PRIMARY KEY, disco_id INTEGER, titulo TEXT NOT NULL, segundos INTEGER NOT NULL DEFAULT 0, audio TEXT NOT NULL DEFAULT '',
      modo TEXT NOT NULL DEFAULT 'adelanto', portada TEXT NOT NULL DEFAULT '', orden INTEGER NOT NULL, visible INTEGER NOT NULL DEFAULT 1);
    CREATE TABLE intentos(ip TEXT NOT NULL, hora INTEGER NOT NULL);");
    $am = 'https://music.apple.com/mx/album/'; $dz = 'https://www.deezer.com/album/';
    $discos = [
        ['Rojo lacro', 'Álbum', '2026', 'img/red.jpg', $am . 'rojo-lacro/6845220131', $dz . '1163818052', [
            ['Rojo lacro', 266], ['No insistas', 329], ['Creo que fue mi error', 243], ['Todo fue por ti', 221], ['El favor', 278], ['Boulevard', 232],
            ['Dulce doctora', 235], ['Mi prioridad', 224], ['Vete ya de aquí', 264], ['Viernes', 179], ['50 sombras de..', 204], ['Así será (feat. Oset EG)', 210],
            ['Un mundo por conquistar', 202], ['Se feliz, hazlo por mi', 299], ['Girasol', 240], ['Lo hermoso del caos', 298]]],
        ['Color azul', 'Álbum', '2025', 'img/azul.jpg', $am . 'color-azul/6772610224', $dz . '685133041', [
            ['No puedo ser como ustedes quieren', 240], ['Metanoia', 243], ['Ojalá fuera diferente', 254], ['Molestar o demostrar', 232], ['Procesos', 258],
            ['Cosmos', 181], ['Aquí sigo', 196], ['Muros', 194], ['Así fue', 176], ['Mi corazón', 290], ['No puedo sin ti', 179], ['Pathetic', 257],
            ['Gracias a ti', 215], ['Tal vez', 311], ['Corazón de mar', 262]]],
        ['Koala Tigre', 'EP', '2023', 'img/koala.jpg', '', $dz . '466650775', []],
        ['Fuck you idiots (Remastered 2025)', 'Sencillo', '2025', 'img/idiots.jpg', $am . 'fuck-you-idiots-remastered-2025-single/6776596697', '', []],
        ['Tormenta Mental', 'Otro', '', 'img/tormenta.jpg', '', '', []],
        ['Todo fue por ti', 'Sencillo', '2026', '', $am . 'todo-fue-por-ti-single/1895024828', $dz . '962443901', []],
        ['Miénteme', 'Sencillo', '2025', '', '', $dz . '760943821', []],
        ['Corazón de mar', 'Sencillo', '2025', '', $am . 'coraz%C3%B3n-de-mar-single/1802979803', $dz . '733938651', []],
        ['Ser como tu', 'Sencillo', '2023', '', '', $dz . '465933125', []],
    ];
    $d = $db->prepare('INSERT INTO discos(titulo,tipo,anio,portada,apple,deezer,orden) VALUES(?,?,?,?,?,?,?)');
    $c = $db->prepare('INSERT INTO canciones(disco_id,titulo,segundos,orden) VALUES(?,?,?,?)');
    foreach ($discos as $i => $x) {
        $pistas = array_pop($x);
        $d->execute([...$x, $i + 1]);
        $id = $db->lastInsertId();
        foreach ($pistas as $n => [$t, $s]) $c->execute([$id, $t, $s, $n + 1]);
    }
    $a = $db->prepare('INSERT INTO ajustes VALUES(?,?)');
    foreach (['destacado' => '1', 'intro' => 'Rojo lacro, su nuevo álbum, ya está disponible. Dieciséis canciones publicadas el 11 de diciembre de 2026.',
        'frase' => 'Si te hace feliz no tienes por qué escuchar a los demás',
        'apple' => 'https://music.apple.com/mx/artist/pedrixx/1780889972', 'deezer' => 'https://www.deezer.com/artist/149639802'] as $k => $v) $a->execute([$k, $v]);
}
/** Perfiles públicos de Pedrixx. Solo llena los que estén vacíos; los del panel no se tocan. */
function agregar_redes(PDO $db): void {
    $a = $db->prepare("INSERT INTO ajustes VALUES(?,?) ON CONFLICT(clave) DO UPDATE SET valor=excluded.valor WHERE ajustes.valor=''");
    foreach (['facebook' => 'https://www.facebook.com/PedrixxOfficial', 'instagram' => 'https://www.instagram.com/pedrixx/',
        'tiktok' => 'https://www.tiktok.com/@pedrixxd', 'youtube' => 'https://www.youtube.com/@Pedrixx',
        'spotify' => 'https://open.spotify.com/artist/6kOfCOwIwo70id32NqFol6'] as $k => $v) $a->execute([$k, $v]);
}

/** Sus videos oficiales y su foto, para que los apartados nuevos no empiecen vacíos. */
function agregar_videos(PDO $db): void {
    $i = $db->prepare('INSERT INTO videos(titulo,youtube,portada,orden) VALUES(?,?,?,?)');
    foreach ([['Lo hermoso del caos', 'kf8A_YZhxAA'], ['Se feliz, hazlo por mi', 'cXQvs-dJzi0'], ['Un mundo por conquistar', '5bEIWmDY4YE'], ['Boulevard', 'gcedUIwz5iA'], ['El favor', 'gAH_hP4lHio'], ['Hoy, mañana y siempre (en vivo)', 'S0QeCidi7_c']] as $n => [$t, $y]) $i->execute([$t, $y, "img/v-$y.jpg", $n + 1]);
    if (!$db->query("SELECT valor FROM ajustes WHERE clave='foto' AND valor<>''")->fetchColumn())
        $db->exec("REPLACE INTO ajustes(clave,valor) VALUES('foto','img/pedrixx-alto.jpg'),('foto_ancha','img/pedrixx-ancho.jpg')");
}
