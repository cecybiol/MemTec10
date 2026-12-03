<?php
// Ejecutar después de configurar app/config.php. No escribe en la base.
require __DIR__.'/../app/bootstrap.php';
$config['nas_base_url']='http://nas.intra.test/programas';
$cases=['diagnostico/test.iso'=>true,'drivers/archivo con espacios.zip'=>true,'../secret'=>false,'/etc/passwd'=>false,'a/../b'=>false,'a/%2e%2e/b'=>false,'https://otro/archivo'=>false,'a\\b'=>false,'a//b'=>false,'a?b'=>false];
foreach($cases as $path=>$valid) if((nasUrl($path)!==null)!==$valid) throw new RuntimeException('Ruta NAS: '.$path);
if(e('<script>')!=='&lt;script&gt;')throw new RuntimeException('Escape HTML');
$config['nas_base_url']='';if(nasUrl('test.iso')!=='http://tallers.esc10sl.edu.ar/descargas/test.iso')throw new RuntimeException('NAS predeterminado');
echo "OK: rutas NAS y escape HTML\n";
