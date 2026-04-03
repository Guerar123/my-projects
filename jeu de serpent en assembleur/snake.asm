[org 0x100]
start:
    mov ax, 0x13
    int 0x10      ; Mode graphique
    
    mov ah, 02h
    mov dh, 10
    mov dl, 10
    int 10h       ; Place curseur
    
    mov al, '!'   ; Affiche juste un point d'exclamation
    mov ah, 0Eh
    int 10h
    
    mov ah, 00h
    int 16h       ; Attend une touche
    
    mov ax, 0x03
    int 0x10      ; Retour texte
    ret