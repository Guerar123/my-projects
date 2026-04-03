@echo off
set JEU_DIR=C:\ASM
set JEU_EXE=test.com

:: Recherche de DOSBox dans les dossiers programmes habituels
if exist "C:\Program Files (x86)\DOSBox-0.74-3\dosbox.exe" (
    set DB_PATH="C:\Program Files (x86)\DOSBox-0.74-3\dosbox.exe"
) else if exist "C:\Program Files\DOSBox-0.74-3\dosbox.exe" (
    set DB_PATH="C:\Program Files\DOSBox-0.74-3\dosbox.exe"
) else (
    echo DOSBox est introuvable. Verifie le chemin d'installation.
    pause
    exit
)

:: Lancement du jeu
start "" %DB_PATH% -c "mount c %JEU_DIR%" -c "c:" -c "%JEU_EXE%" -c "exit"