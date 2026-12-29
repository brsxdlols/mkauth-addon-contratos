<?php
// The web worker cannot attest to the PHP Central kernel policy.
function verificarAppArmor() {
    require_once __DIR__.'/../config.php';
    $ok = is_dir(CONTRATOS_DIR) && is_writable(CONTRATOS_DIR) && (PHP_OS === 'WINNT' || is_executable(CONTRATOS_DIR));
    return array(
        'ok'=>$ok,
        'mensagem'=>$ok ? 'Diretório acessível ao painel.' : 'Confira o diretório configurado e as permissões do processo PHP.',
        'detalhes'=>array('A verificação do painel não confirma a política do PHP Central.',
            'Para inspecionar o AppArmor, execute o diagnóstico a partir do pacote oficial em uma pasta administrativa privada.'),
        'comando_correcao'=>'python3 -I -B installers/apparmor.py diagnose'
    );
}
