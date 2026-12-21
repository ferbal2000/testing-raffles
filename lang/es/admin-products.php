<?php

return [
    'fields' => [
        'name' => [
            'label' => 'Nombre',
        ],
        'description' => [
            'label' => 'Descripción',
        ],
        'price' => [
            'label' => 'Precio de referencia (USD)',
        ],
        'image' => [
            'label' => 'Imagen',
        ],
    ],
    'index' => [
        'title' => 'Productos',
        'description' => 'Revisá los productos precargados desde la administración.',
        'placeholder_description' => 'Sin descripción',
        'actions' => [
            'create' => 'Crear producto',
            'edit' => 'Editar',
        ],
        'columns' => [
            'name' => 'Nombre',
            'description' => 'Descripción',
            'price' => 'Precio de referencia (USD)',
            'actions' => 'Acciones',
        ],
        'empty' => [
            'title' => 'Todavía no hay productos.',
            'description' => 'Aún no hay productos cargados.',
        ],
    ],
    'create' => [
        'title' => 'Crear producto',
        'description' => 'Completá el nombre, la descripción opcional y el precio de referencia en dólares estadounidenses.',
        'fields' => [
            'name' => [
                'label' => 'Nombre',
                'help' => 'Ingresá un nombre de hasta 100 caracteres.',
            ],
            'description' => [
                'label' => 'Descripción',
                'help' => 'Opcional. Texto plano de hasta 5000 caracteres.',
            ],
            'price' => [
                'label' => 'Precio de referencia (USD)',
                'help' => 'Obligatorio, mayor que cero y con hasta dos decimales. Usá punto como separador decimal.',
            ],
            'image' => [
                'label' => 'Imagen (opcional)',
                'help' => 'Opcional. Formatos JPG, PNG o WebP de hasta 2 MiB y 4096 × 4096 píxeles.',
            ],
        ],
        'actions' => [
            'submit' => 'Crear producto',
            'cancel' => 'Volver al listado',
        ],
        'flash' => [
            'success' => 'El producto se creó.',
        ],
    ],
    'edit' => [
        'title' => 'Editar producto',
        'description' => 'Actualizá el nombre, la descripción opcional y el precio de referencia en dólares estadounidenses.',
        'identity' => 'ID: :id',
        'fields' => [
            'name' => [
                'label' => 'Nombre',
                'help' => 'Ingresá un nombre de hasta 100 caracteres.',
            ],
            'description' => [
                'label' => 'Descripción',
                'help' => 'Opcional. Texto plano de hasta 5000 caracteres.',
            ],
            'price' => [
                'label' => 'Precio de referencia (USD)',
                'help' => 'Obligatorio, mayor que cero y con hasta dos decimales. Usá punto como separador decimal.',
            ],
            'image' => [
                'label' => 'Imagen (opcional)',
                'help' => 'Opcional. Subí una imagen para reemplazar la actual. Formatos JPG, PNG o WebP de hasta 2 MiB y 4096 × 4096 píxeles.',
            ],
        ],
        'image' => [
            'current' => 'Imagen actual',
            'alt' => 'Imagen actual de :name',
        ],
        'actions' => [
            'submit' => 'Guardar cambios',
            'cancel' => 'Volver al listado',
        ],
        'flash' => [
            'success' => 'El producto se actualizó.',
        ],
    ],
    'validation' => [
        'name_required' => 'Ingresá un nombre para el producto.',
        'name_string' => 'El nombre del producto debe ser texto.',
        'name_max' => 'El nombre del producto no puede superar los 100 caracteres.',
        'description_string' => 'La descripción del producto debe ser texto.',
        'description_max' => 'La descripción del producto no puede superar los 5000 caracteres.',
        'price_required' => 'Ingresá un precio de referencia en USD.',
        'price_string' => 'El precio de referencia debe ser texto.',
        'price_invalid' => 'Ingresá un precio de referencia válido en USD, mayor que cero y con hasta dos decimales.',
        'image_file' => 'La imagen debe ser un archivo válido.',
        'image_type' => 'La imagen debe ser un archivo JPG, PNG o WebP.',
        'image_max' => 'La imagen no puede superar los 2 MiB (2048 KiB).',
        'image_dimensions' => 'La imagen no puede superar los 4096 × 4096 píxeles.',
        'image_uploaded' => 'No se pudo cargar la imagen.',
    ],
    'errors' => [
        'image_save_failed' => 'No se pudo guardar la imagen del producto. Intentá nuevamente.',
    ],
];
