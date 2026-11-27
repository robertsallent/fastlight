<?php
    echo "<h1>Test de la librería XML</h1>";

    // Los datos inventados permiten probar campos anidados sin consultar la base de datos.
    $perfiles = [
        (object) [
            'nombre' => 'Ana',
            'direccion' => (object) ['ciudad' => 'Sabadell', 'codigoPostal' => '08201'],
            'roles' => ['lector', 'editor']
        ],
        (object) [
            'nombre' => 'Pol',
            'direccion' => (object) ['ciudad' => 'Girona', 'codigoPostal' => '17001'],
            'roles' => []
        ]
    ];

    echo "<h2>Probando XML::encode()</h2>";
    $xml = XML::encode($perfiles, 'perfiles', 'perfil');
    echo "<pre>".htmlspecialchars($xml, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</pre>";

    echo "<h2>Probando XML::decode()</h2>";
    echo "<p>Cada perfil se convierte en un objeto. La dirección se recupera como array asociativo y los roles como lista.</p>";
    dump(XML::decode($xml, stdClass::class, false));
