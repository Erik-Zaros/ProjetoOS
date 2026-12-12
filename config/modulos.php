<?php

$globalImports = [
    'css' => [
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
        'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css',
        'https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/styles/overlayscrollbars.min.css',
        '../plugins/flatpickr/flatpickr.min.css',
        'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css',
        'https://code.jquery.com/ui/1.14.2/themes/base/jquery-ui.css',
        '../public/adminlte/dist/css/adminlte.min.css',
        '../plugins/actionDropdown/actionDropdown.css',
        '../public/css/layout.css',
        '../public/css/form.css',
        '../public/css/button.css',
        '../public/css/link.css',
        '../public/css/icone.css',
    ],
    'js' => [
        'https://code.jquery.com/jquery-3.7.1.min.js',
        'https://code.jquery.com/ui/1.14.2/jquery-ui.min.js',
        'https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js',
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
        'https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/browser/overlayscrollbars.browser.es6.min.js',
        '../public/adminlte/dist/js/adminlte.min.js',
        'https://cdn.jsdelivr.net/npm/sweetalert2@11',
        '../plugins/flatpickr/flatpickr.min.js',
        '../plugins/flatpickr/l10n/pt.js',
        '../plugins/actionDropdown/actionDropdown.js',
        '../public/js/alerta.js',
        '../public/js/form_validator.js',
        '../public/js/lupa.js',
        '../public/js/layout.js',
        '../public/js/log_auditor.js',
        '../public/js/carregando.js',
    ],
];

$modulos = [
    'usuario' => [
        'titulo' => 'Gestão de Usuários',
        'icone'  => 'bi bi-person-circle',
        'perfis' => ['master'],
        'telas'  => [
            'usuario' => [
                'titulo' => 'Gestão de Usuários',
                'perfis' => ['master'],
                'css'    => ['../public/css/usuario.css', '../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/usuario.js', '../plugins/dataTable/dataTable.js'],
            ],
        ],
    ],
    'dashboard' => [
        'titulo' => 'Dashboard Geral',
        'icone'  => 'bi bi-pie-chart-fill',
        'perfis' => ['master', 'gerente', 'financeiro', 'tecnico'],
        'telas'  => [
            'menu' => [
                'titulo' => 'Dashboard Geral',
                'perfis' => ['master', 'gerente', 'financeiro', 'tecnico'],
                'css'    => ['../public/css/menu.css', '../plugins/dataTable/dataTable.css'],
                'js'     => [
                    'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js',
                    '../public/js/menu.js',
                    '../plugins/dataTable/dataTable.js',
                ],
            ],
        ],
    ],
    'relatorios' => [
        'titulo' => 'Relatórios',
        'icone'  => 'bi bi-clipboard-data',
        'perfis' => ['master', 'gerente', 'financeiro'],
        'telas'  => [
            'relatorio_cliente' => [
                'titulo' => 'Clientes',
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => ['../public/css/relatorio_cliente.css', '../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/relatorio_cliente.js', '../plugins/dataTable/dataTable.js'],
            ],
        ],
    ],
    'cadastros' => [
        'titulo' => 'Cadastros',
        'icone'  => 'bi bi-folder-fill',
        'perfis' => ['master', 'gerente', 'financeiro'],
        'telas'  => [
            'cliente' => [
                'titulo' => 'Clientes',
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => ['../public/css/cliente.css', '../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/cliente.js', '../plugins/dataTable/dataTable.js'],
            ],
            'produto' => [
                'titulo' => 'Produtos',
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => ['../public/css/produto.css', '../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/produto.js', '../plugins/dataTable/dataTable.js'],
            ],
            'peca' => [
                'titulo' => 'Peças',
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => ['../public/css/peca.css', '../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/peca.js', '../plugins/dataTable/dataTable.js'],
            ],
            'servico_realizado' => [
                'titulo' => 'Serviço Realizado',
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => ['../public/css/servico_realizado.css', '../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/servico_realizado.js', '../plugins/dataTable/dataTable.js'],
            ],
            'lista_basica' => [
                'titulo' => 'Lista Básica',
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => ['../public/css/lista_basica.css', '../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/lista_basica.js', '../plugins/dataTable/dataTable.js'],
            ],
            'tipo_atendimento' => [
                'titulo' => 'Tipo de Atendimento',
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => ['../public/css/tipo_atendimento.css', '../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/tipo_atendimento.js', '../plugins/dataTable/dataTable.js'],
            ],
            'defeito_constatado' => [
                'titulo' => 'Defeito Constatado',
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => ['../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/defeito_constatado.js', '../plugins/dataTable/dataTable.js'],
            ],
            'tabela_preco' => [
                'titulo' => 'Tabela de Preço',
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => ['../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/tabela_preco.js', '../plugins/dataTable/dataTable.js'],
            ],
            'tabela_preco_item' => [
                'titulo' => 'Itens Tabela de Preço',
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => ['../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/tabela_preco_item.js', '../plugins/dataTable/dataTable.js'],
            ],
        ],
    ],
    'estoque' => [
        'titulo' => 'Estoque',
        'icone'  => 'bi bi-box2-fill',
        'perfis' => ['master', 'gerente', 'financeiro', 'tecnico'],
        'telas'  => [
            'cadastra_movimentacao' => [
                'titulo' => 'Lançar Movimentação',
                'perfis' => ['master', 'gerente', 'financeiro', 'tecnico'],
                'css'    => ['../public/css/estoque.css'],
                'js'     => ['../public/js/estoque_lancar.js'],
            ],
            'consulta_estoque' => [
                'titulo' => 'Consulta Estoque',
                'perfis' => ['master', 'gerente', 'financeiro', 'tecnico'],
                'css'    => ['../public/css/estoque.css', '../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/consulta_estoque.js', '../plugins/dataTable/dataTable.js'],
            ],
        ],
    ],
    'ordem_servico' => [
        'titulo' => 'Ordem de Serviço',
        'icone'  => 'bi bi-tools',
        'perfis' => ['master', 'gerente', 'financeiro', 'tecnico'],
        'telas'  => [
            'cadastra_os' => [
                'titulo' => 'Cadastrar OS',
                'perfis' => ['master', 'gerente', 'financeiro', 'tecnico'],
                'css'    => ['../public/css/cadastraOS.css'],
                'js'     => ['../public/js/orcamento_os.js', '../public/js/cadastra_os.js'],
            ],
            'consulta_os' => [
                'titulo' => 'Consultar OS',
                'perfis' => ['master', 'gerente', 'financeiro', 'tecnico'],
                'css'    => ['../public/css/consultaOS.css', '../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/consulta_os.js', '../plugins/dataTable/dataTable.js'],
            ],
            'os_press' => [
                'titulo' => 'Detalhes da OS',
                'menu'   => false,
                'perfis' => ['master', 'gerente', 'financeiro', 'tecnico'],
                'css'    => ['../public/css/osPress.css'],
                'js'     => ['../public/js/orcamento_os.js', '../public/js/consulta_os.js'],
            ],
            'imprimir_orcamento' => [
                'titulo' => 'Imprimir Orçamento',
                'menu'   => false,
                'perfis' => ['master', 'gerente', 'financeiro'],
                'css'    => [],
                'js'     => [],
            ],
            'painel_orcamentos' => [
                'titulo' => 'Painel de Orçamentos',
                'perfis' => ['master', 'financeiro'],
                'css'    => ['../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/orcamento_os.js', '../public/js/painel_orcamentos.js', '../plugins/dataTable/dataTable.js'],
            ],
            'painel_tecnico' => [
                'titulo' => 'Painel Técnico',
                'perfis' => ['master', 'gerente', 'financeiro', 'tecnico'],
                'css'    => ['../plugins/dataTable/dataTable.css'],
                'js'     => ['../public/js/painel_tecnico.js', '../plugins/dataTable/dataTable.js'],
            ],
        ],
    ],
    'configuracoes' => [
        'titulo' => 'Configurações',
        'icone'  => 'bi bi-gear-fill',
        'perfis' => ['master', 'financeiro'],
        'telas'  => [
            'valor_hora' => [
                'titulo' => 'Valor Hora',
                'perfis' => ['master', 'financeiro'],
                'css'    => [],
                'js'     => ['../public/js/valor_hora.js'],
            ],
        ],
    ],
];
