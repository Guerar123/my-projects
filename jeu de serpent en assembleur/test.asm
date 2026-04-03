[org 0x100]

start:
    call load_scores ; Charger les records ET les paramètres (son, couleur)
    ; --- MENU PRINCIPAL ---
    mov ax, 0x03
    int 0x10
    mov dx, msg_menu
    mov ah, 09h
    int 21h

wait_choice:
    mov ah, 00h
    int 16h
    cmp al, '1'
    je set_easy
    cmp al, '2'
    je set_medium
    cmp al, '3'
    je set_hard
    cmp al, '4'
    je menu_record
    cmp al, '5'
    je quit_game
    cmp al, '6'
    je menu_sound
    cmp al, '7'
    je menu_color
    jmp wait_choice

; --- GESTION DU CHARGEMENT/SAUVEGARDE ---

load_scores:
    mov ah, 3Dh
    mov al, 0
    mov dx, file_name
    int 21h
    jc no_file
    
    mov bx, ax
    mov ah, 3Fh
    mov cx, 5          ; On lit 5 octets (3 records + sound + color)
    mov dx, best_easy
    int 21h
    
    mov ah, 3Eh
    int 21h
no_file:
    ret

save_scores:
    mov ah, 3Ch
    mov cx, 0
    mov dx, file_name
    int 21h
    jc save_error
    
    mov bx, ax
    mov ah, 40h
    mov cx, 5          ; On sauvegarde 5 octets
    mov dx, best_easy
    int 21h
    
    mov ah, 3Eh
    int 21h
save_error:
    ret

; --- GESTION DES COULEURS ---
menu_color:
    mov ax, 0x03
    int 0x10
    mov dx, msg_sel_color
    mov ah, 09h
    int 21h
wait_col_choice:
    mov ah, 00h
    int 16h
    cmp al, '1'
    je set_col_green
    cmp al, '2'
    je set_col_blue
    cmp al, '3'
    je set_col_red
    jmp wait_col_choice

set_col_green:
    mov byte [snake_color], 2
    call save_scores    ; Sauvegarde immédiate du choix
    jmp start
set_col_blue:
    mov byte [snake_color], 1
    call save_scores
    jmp start
set_col_red:
    mov byte [snake_color], 4
    call save_scores
    jmp start

; --- GESTION DU SON ---
menu_sound:
    mov ax, 0x03
    int 0x10
    mov dx, msg_sel_sound
    mov ah, 09h
    int 21h
wait_sound:
    mov ah, 00h
    int 16h
    cmp al, '1'
    je enable_sound
    cmp al, '2'
    je disable_sound
    jmp wait_sound

enable_sound:
    mov byte [sound_enabled], 1
    call save_scores    ; Sauvegarde immédiate pour que ça reste activé
    jmp start
disable_sound:
    mov byte [sound_enabled], 0
    call save_scores    ; Sauvegarde du choix désactivé
    jmp start

; --- GESTION DES RECORDS ---
menu_record:
    mov ax, 0x03
    int 0x10
    mov dx, msg_sel_rec
    mov ah, 09h
    int 21h
wait_rec:
    mov ah, 00h
    int 16h
    cmp al, '1'
    je show_easy_rec
    cmp al, '2'
    je show_med_rec
    cmp al, '3'
    je show_hard_rec
    jmp wait_rec

show_easy_rec:
    mov dx, msg_r_easy
    mov al, [best_easy]
    jmp display_rec_final
show_med_rec:
    mov dx, msg_r_med
    mov al, [best_medium]
    jmp display_rec_final
show_hard_rec:
    mov dx, msg_r_hard
    mov al, [best_hard]

display_rec_final:
    push ax
    mov ah, 09h
    int 21h
    pop ax
    call convert_and_print
    mov dx, msg_back_any
    mov ah, 09h
    int 21h
    mov ah, 00h
    int 16h
    jmp start

; --- DIFFICULTÉ ---
set_easy:
    mov word [delay_val], 0x0008
    mov byte [current_mode], 1
    jmp start_game
set_medium:
    mov word [delay_val], 0x0004
    mov byte [current_mode], 2
    jmp start_game
set_hard:
    mov word [delay_val], 0x0001
    mov byte [current_mode], 3
    jmp start_game

quit_game:
    mov ax, 0x03
    int 0x10
    mov ax, 4C00h
    int 21h

start_game:
    mov byte [score_val], 0
    mov byte [length], 3
    mov byte [snake_x], 15
    mov byte [snake_y], 10
    mov byte [dir], 1
    mov ax, 0x0013
    int 0x10

game_loop:
    call clear_screen
    call draw_ui
    call draw_border
    call draw_apple
    
    cmp byte [current_mode], 3
    jne skip_obs_draw
    call draw_obstacles
skip_obs_draw:

    call draw_snake_body
    call check_keyboard
    call move_snake
    call check_collisions
    
    mov cx, [delay_val]
    mov dx, 0x93E0
    mov ah, 0x86
    int 0x15
    jmp game_loop

; --- COLLISIONS ---
check_collisions:
    mov al, [snake_x]
    cmp al, [apple_x]
    jne check_obs_collision
    mov al, [snake_y]
    cmp al, [apple_y]
    jne check_obs_collision
    
    call play_beep
    inc byte [score_val]
    inc byte [length]
    call spawn_apple
    ret

check_obs_collision:
    cmp byte [current_mode], 3
    jne check_self_collision
    mov cx, 4
    xor si, si
obs_hit_loop:
    mov al, [snake_x]
    cmp al, [obs_x + si]
    jne next_obs_c
    mov al, [snake_y]
    cmp al, [obs_y + si]
    je die
next_obs_c:
    inc si
    loop obs_hit_loop

check_self_collision:
    mov si, 1
    mov cl, [length]
    dec cl
    jz check_walls
self_hit_loop:
    mov al, [snake_x]
    cmp al, [snake_x + si]
    jne next_seg_check
    mov al, [snake_y]
    cmp al, [snake_y + si]
    je die
next_seg_check:
    inc si
    loop self_hit_loop

check_walls:
    cmp byte [snake_x], 5
    jle die
    cmp byte [snake_x], 34
    jge die
    cmp byte [snake_y], 4
    jle die
    cmp byte [snake_y], 20
    jge die
    ret

; --- MORT ---
die:
    call play_die_sound
    mov cx, 4
blink_loop:
    push cx
    mov dh, [snake_y]
    mov dl, [snake_x]
    call set_cursor
    mov al, ' '
    call print_char
    mov cx, 0x0002
    mov dx, 0x4240
    mov ah, 0x86
    int 15h
    mov dh, [snake_y]
    mov dl, [snake_x]
    call set_cursor
    mov bl, 4
    mov al, 'X'
    call print_char_color
    mov cx, 0x0002
    mov dx, 0x4240
    mov ah, 0x86
    int 15h
    pop cx
    loop blink_loop

    mov dh, 9
    mov dl, 12
    call set_cursor
    mov dx, msg_die
    mov bl, 0x84
    call print_string_color

    mov dh, 11
    mov dl, 11
    call set_cursor
    mov dx, msg_final_score
    mov bl, 0x0F
    call print_string_color

    mov dh, 11
    mov dl, 26
    call set_cursor
    mov al, [score_val]
    mov bl, 0x0A
    call convert_and_print_color

    mov al, [score_val]
    cmp byte [current_mode], 1
    je upd_easy
    cmp byte [current_mode], 2
    je upd_med
    cmp byte [current_mode], 3
    je upd_hard
    jmp show_end_options

upd_easy:
    cmp al, [best_easy]
    jbe show_end_options
    mov [best_easy], al
    call save_scores
    jmp show_end_options
upd_med:
    cmp al, [best_medium]
    jbe show_end_options
    mov [best_medium], al
    call save_scores
    jmp show_end_options
upd_hard:
    cmp al, [best_hard]
    jbe show_end_options
    mov [best_hard], al
    call save_scores

show_end_options:
    mov dh, 14
    mov dl, 8
    call set_cursor
    mov dx, msg_retry
    mov bl, 0x0B
    call print_string_color

    mov dh, 16
    mov dl, 8
    call set_cursor
    mov dx, msg_back_menu
    mov bl, 0x07
    call print_string_color
    
wait_end_choice:
    mov ah, 00h
    int 16h
    cmp al, 'r'
    je start_game
    cmp al, 'R'
    je start_game
    cmp al, 'm'
    je start
    cmp al, 'M'
    je start
    jmp wait_end_choice

move_snake:
    mov al, [length]
    xor ah, ah
    mov si, ax
m_s_shift:
    mov al, [snake_x + si - 1]
    mov [snake_x + si], al
    mov al, [snake_y + si - 1]
    mov [snake_y + si], al
    dec si
    jnz m_s_shift
    
    cmp byte [dir], 0
    je d_u
    cmp byte [dir], 1
    je d_r
    cmp byte [dir], 2
    je d_d
    cmp byte [dir], 3
    je d_l
    ret

d_u: dec byte [snake_y]
    ret
d_d: inc byte [snake_y]
    ret
d_l: dec byte [snake_x]
    ret
d_r: inc byte [snake_x]
    ret

draw_snake_body:
    xor si, si
    mov cl, [length]
d_s_loop:
    push cx
    mov dl, [snake_x + si]
    mov dh, [snake_y + si]
    call set_cursor
    mov bl, [snake_color]
    cmp si, 0
    je draw_head
    mov al, 0xB0 
    jmp draw_segment
draw_head:
    mov al, 0x02 
draw_segment:
    call print_char_color
    inc si
    pop cx
    loop d_s_loop
    ret

draw_border:
    mov dh, 4
    mov dl, 5
b_h1:
    call set_cursor
    mov al, '*'
    call print_char
    inc dl
    cmp dl, 35
    jne b_h1
    mov dh, 20
    mov dl, 5
b_h2:
    call set_cursor
    mov al, '*'
    call print_char
    inc dl
    cmp dl, 35
    jne b_h2
    mov dh, 4
    mov dl, 5
b_v1:
    call set_cursor
    mov al, '*'
    call print_char
    inc dh
    cmp dh, 21
    jne b_v1
    mov dh, 4
    mov dl, 34
b_v2:
    call set_cursor
    mov al, '*'
    call print_char
    inc dh
    cmp dh, 21
    jne b_v2
    ret

draw_apple:
    mov dh, [apple_y]
    mov dl, [apple_x]
    call set_cursor
    mov al, 0x0F 
    call print_char
    ret

draw_obstacles:
    mov cx, 4
    xor si, si
obs_loop:
    push cx
    mov dl, [obs_x + si]
    mov dh, [obs_y + si]
    call set_cursor
    mov bl, 0x0E ; Jaune
    mov al, 0xB1 ; Bloc
    call print_char_color
    inc si
    pop cx
    loop obs_loop
    ret

set_cursor:
    mov ah, 02h
    xor bh, bh
    int 10h
    ret

print_char:
    mov ah, 0Eh
    int 10h
    ret

print_char_color:
    mov ah, 09h
    mov bh, 0
    mov cx, 1
    int 10h
    ret

print_char_color_direct:
    mov ah, 09h
    mov bh, 0
    mov cx, 1
    int 10h
    mov ah, 03h
    mov bh, 0
    int 10h
    inc dl
    call set_cursor
    ret

print_string_color:
    mov si, dx
print_s_c_loop:
    mov al, [si]
    cmp al, '$'
    je print_s_c_end
    push si
    call print_char_color_direct
    pop si
    inc si
    jmp print_s_c_loop
print_s_c_end:
    ret

clear_screen:
    mov ax, 0600h
    mov bh, 07h
    mov cx, 0000h
    mov dx, 184Fh
    int 10h
    ret

draw_ui:
    mov dh, 1
    mov dl, 5
    call set_cursor
    mov dx, msg_welcome
    mov ah, 09h
    int 21h
    mov al, [score_val]
    call convert_and_print
    ret

spawn_apple:
    mov ah, 00h
    int 1Ah      
    mov ax, dx
    xor dx, dx
    mov bx, 25   
    div bx
    add dl, 7    
    mov [apple_x], dl

    mov ah, 00h
    int 1Ah
    mov ax, dx
    imul ax, 31  
    add ax, 17   
    xor dx, dx
    mov bx, 13   
    div bx
    add dl, 6    
    mov [apple_y], dl

    xor si, si
    mov cl, [length]
check_apple_loop:
    mov al, [apple_x]
    cmp al, [snake_x + si]
    jne next_apple_seg
    mov al, [apple_y]
    cmp al, [snake_y + si]
    je spawn_apple 
next_apple_seg:
    inc si
    loop check_apple_loop

    cmp byte [current_mode], 3
    jne apple_finish
    mov cx, 4
    xor si, si
check_obs_apple:
    mov al, [apple_x]
    cmp al, [obs_x + si]
    jne next_oa
    mov al, [apple_y]
    cmp al, [obs_y + si]
    je spawn_apple
next_oa:
    inc si
    loop check_obs_apple

apple_finish:
    ret

play_beep:
    cmp byte [sound_enabled], 0
    je skip_beep
    mov al, 0xB6
    out 43h, al
    mov ax, 1193
    out 42h, al
    mov al, ah
    out 42h, al
    in al, 61h
    or al, 3
    out 61h, al
    mov cx, 1
    mov dx, 86A0h
    mov ah, 86h
    int 15h
    in al, 61h
    and al, 0FCh
    out 61h, al
skip_beep:
    ret

play_die_sound:
    cmp byte [sound_enabled], 0
    je skip_die
    mov al, 0xB6
    out 43h, al
    mov ax, 2500
    out 42h, al
    mov al, ah
    out 42h, al
    in al, 61h
    or al, 3
    out 61h, al
    mov cx, 7
    mov dx, 0A120h
    mov ah, 86h
    int 15h
    in al, 61h
    and al, 0FCh
    out 61h, al
skip_die:
    ret

convert_and_print:
    xor ah, ah
    mov bl, 10
    div bl
    push ax
    mov dl, al
    add dl, '0'
    mov ah, 02h
    int 21h
    pop ax
    mov dl, ah
    add dl, '0'
    mov ah, 02h
    int 21h
    ret

convert_and_print_color:
    xor ah, ah
    mov dl, 10
    div dl
    push ax
    mov dl, al
    add dl, '0'
    mov al, dl
    call print_char_color_direct
    pop ax
    mov dl, ah
    add dl, '0'
    mov al, dl
    call print_char_color_direct
    ret

check_keyboard:
    mov ah, 01h
    int 16h
    jz no_k
    mov ah, 00h
    int 16h
    cmp ah, 48h
    je s_u
    cmp ah, 50h
    je s_d
    cmp ah, 4Bh
    je s_l
    cmp ah, 4Dh
    je s_r
no_k:
    ret
s_u:
    cmp byte [dir], 2
    je no_k
    mov byte [dir], 0
    ret
s_d:
    cmp byte [dir], 0
    je no_k
    mov byte [dir], 2
    ret
s_l:
    cmp byte [dir], 1
    je no_k
    mov byte [dir], 3
    ret
s_r:
    cmp byte [dir], 3
    je no_k
    mov byte [dir], 1
    ret

; --- DATA ---
file_name      db 'SCORES.DAT', 0
msg_menu      db '--- Groupe 3 jeu Snake ---', 13, 10
              db '   1 - FACILE', 13, 10
              db '   2 - MOYEN', 13, 10
              db '   3 - DIFFICILE', 13, 10
              db '   4 - RECORD', 13, 10
              db '   5 - QUITTER', 13, 10
              db '   6 - SON', 13, 10
              db '   7 - COULEUR', 13, 10, '$'
msg_sel_rec   db 'RECORD POUR:',13,10
              db '1-FACILE',13,10
              db '2-MOYEN',13,10
              db '3-DIFFICILE$', 13, 10, '$'
msg_sel_sound db 'SON: 1-ACTIVER',13,10
              db '2-DESACTIVER$', 13, 10, '$'
msg_sel_color db 'COULEUR:',13,10
              db '1-VERT',13,10
              db '2-BLEU', 13,10 
              db '3-ROUGE$', 13, 10, '$'
msg_r_easy    db 'RECORD FACILE: $'
msg_r_med     db 'RECORD MOYEN: $'
msg_r_hard    db 'RECORD DIFFICILE: $'
msg_back_any  db 13, 10, 'Appuyez pour revenir...$'
msg_welcome   db 'Score: $'
msg_die       db '--- GAME OVER ---$'
msg_final_score db 'SCORE FINAL : $'
msg_retry     db '[R] RECOMMENCER LE NIVEAU$'
msg_back_menu db '[M] RETOUR AU MENU$'

obs_x db 12, 28, 12, 28
obs_y db 8, 8, 16, 16

snake_x       times 100 db 0
snake_y       times 100 db 0
apple_x       db 22
apple_y       db 12
length        db 3
dir           db 1
score_val     db 0
current_mode  db 0

; --- ORDRE IMPORTANT POUR LA SAUVEGARDE (5 OCTETS) ---
best_easy     db 0
best_medium   db 0
best_hard     db 0
sound_enabled db 0
snake_color   db 2

delay_val     dw 0