<?php

return [
    'title' => 'Detalle del sorteo',
    'identity' => 'ID del sorteo: :id',
    'status_label' => 'Estado',
    'availability_label' => 'Disponibilidad',
    'availability_date_note' => 'Las fechas informadas no abren ni cierran las inscripciones automáticamente.',
    'starts_at_label' => 'Inicio informado',
    'ends_at_label' => 'Cierre informado',
    'empty_date' => 'Sin fecha informada',
    'participation' => [
        'title' => 'Participá en este sorteo',
        'description' => 'Solo las personas con una cuenta registrada pueden inscribirse.',
        'guest_description' => 'Ingresá a tu cuenta o creá una para participar.',
        'name_label' => 'Nombre',
        'email_label' => 'Correo electrónico',
        'login_link' => 'Ingresar a tu cuenta',
        'register_link' => 'Crear una cuenta',
        'submit' => 'Quiero participar',
        'auth_required' => 'Ingresá a tu cuenta para participar en este sorteo.',
        'success' => 'Tu participación quedó registrada.',
        'duplicate' => 'Ese correo ya estaba registrado para este sorteo.',
        'unavailable' => 'La participación no está disponible en este momento.',
        'errors' => 'Revisá los datos del formulario e intentá de nuevo.',
        'registration_count' => '{0} Todavía no hay personas registradas en este sorteo.|{1} 1 persona ya está registrada en este sorteo.|[2,*] :count personas ya están registradas en este sorteo.',
    ],
    'status' => [
        'published' => 'Sorteo publicado',
        'unknown' => 'Estado no disponible',
    ],
    'availability' => [
        'open' => 'Las inscripciones están abiertas',
        'not_open' => 'Las inscripciones todavía no abrieron',
        'closed' => 'Las inscripciones están cerradas',
    ],
];
