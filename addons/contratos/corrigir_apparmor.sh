#!/bin/sh
# Retired entry point. Never run writable web application code as root.
echo 'Use o pacote oficial extraído em uma pasta administrativa privada.'
echo 'Diagnóstico: python3 -I -B installers/apparmor.py diagnose'
echo 'Reparo: python3 -I -B installers/apparmor.py repair'
exit 2
