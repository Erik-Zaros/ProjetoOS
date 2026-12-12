# ProjetoOS 🛠️

> **Sistema Integrado de Gestão de Ordens de Serviço, Orçamentos, Diagnósticos, Estoque, Anexos (TcUploader 2.0) e Portal Externo do Cliente para Postos Autorizados e Assistências Técnicas.**

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-14%2B-336791?style=for-the-badge&logo=postgresql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![AdminLTE](https://img.shields.io/badge/AdminLTE-v4-blue?style=for-the-badge)
![Composer](https://img.shields.io/badge/Composer-2.x-885630?style=for-the-badge&logo=composer&logoColor=white)
![License](https://img.shields.io/badge/License-Proprietary-red?style=for-the-badge)

---

## 📑 Sumário

- [Visão Geral](#-visão-geral)
- [Principais Funcionalidades](#-principais-funcionalidades)
- [Perfis de Acesso & Controle Centralizado](#-perfis-de-acesso--controle-centralizado)
- [Ciclo de Vida da OS (8 Status Automáticos)](#-ciclo-de-vida-da-os-8-status-automáticos)
- [Plugin TcUploader 2.0 (Anexos & AWS S3-Ready)](#-plugin-tcuploader-20-anexos--aws-s3-ready)
- [Arquitetura & Estrutura do Projeto](#-arquitetura--estrutura-do-projeto)
- [Stack Tecnológica](#-stack-tecnológica)
- [Telas do Sistema & Espaços para Prints](#-telas-do-sistema--espaços-para-prints)
  - [1. Página Inicial & Login](#1-página-inicial--login)
  - [2. Dashboard Geral](#2-dashboard-geral)
  - [3. Gestão de Usuários & Perfis](#3-gestão-de-usuários--perfis)
  - [4. Cadastros Básicos (Clientes, Produtos, Peças, Lista Básica)](#4-cadastros-básicos-clientes-produtos-peças-lista-básica)
  - [5. Serviços Realizados, Tipos de Atendimento & Defeitos Constatados](#5-serviços-realizados-tipos-de-atendimento--defeitos-constatados)
  - [6. Tabela de Preços, Itens & Importação CSV/TXT em Massa](#6-tabela-de-preços-itens--importação-csvtxt-em-massa)
  - [7. Cadastro de Ordem de Serviço, Diagnóstico, Peças & TcUploader](#7-cadastro-de-ordem-de-serviço-diagnóstico-peças--tcuploader)
  - [8. Consulta de OS com Contadores Clicáveis por Status](#8-consulta-de-os-com-contadores-clicáveis-por-status)
  - [9. Detalhes da OS (OS Press), Timeline & Bloco de Orçamento](#9-detalhes-da-os-os-press-timeline--bloco-de-orçamento)
  - [10. Painel Técnico](#10-painel-técnico)
  - [11. Painel de Orçamentos & Impressão](#11-painel-de-orçamentos--impressão)
  - [12. Portal Externo do Cliente (Aprovação / Reprovação com CPF)](#12-portal-externo-do-cliente-aprovação--reprovação-com-cpf)
  - [13. Estoque (Movimentação & Consulta de Saldos)](#13-estoque-movimentação--consulta-de-saldos)
  - [14. Configurações (Valor Hora)](#14-configurações-valor-hora)
  - [15. Relatório Avançado de Clientes & Exportação CSV](#15-relatório-avançado-de-clientes--exportação-csv)
  - [16. Modais Base, Lupas com Cadastro Rápido, Log Auditor & Modo Escuro](#16-modais-base-lupas-com-cadastro-rápido-log-auditor--modo-escuro)
- [Instalação e Configuração](#-instalação-e-configuração)
- [Rotinas Automatizadas (Cron Jobs)](#-rotinas-automatizadas-cron-jobs)
- [Segurança & Boas Práticas](#-segurança--boas-práticas)
- [Autor](#-autor)

---

## 🌟 Visão Geral

O **ProjetoOS** é uma plataforma completa desenvolvida em **PHP 8+**, **PostgreSQL 14+** e **Bootstrap 5.3 + AdminLTE 4** para gestão ponta a ponta de **Postos Autorizados e Assistências Técnicas**.

O sistema opera com isolamento **multi-tenant por posto**, arquitetura em camadas (`Controller` → `Service` → `Validator` → `Repository` → `Model`), endpoints AJAX padronizados via `AjaxDispatcher` + `Response`, controle centralizado de menus/permissões com cache em disco, auditoria completa com resolução automática de IDs para descrições legíveis, além de um novo ecossistema de anexos (**TcUploader 2.0**) preparado para armazenamento local (`/tmp/tdocs/`) ou **AWS S3**.

---

## 🚀 Principais Funcionalidades

### 🛠️ Core de Ordens de Serviço & Diagnóstico
- **Abertura e Edição Completa (`cadastra_os`)**: Campos estruturados de consumidor (autocomplete + ViaCEP em cache), produto (lupa por código/descrição com cadastro rápido no modal), defeito reclamado, diagnóstico por múltiplos defeitos constatados (`tbl_diagnostico`), múltiplas linhas de peças via Lista Básica com controle individual de baixa no estoque (`baixar_estoque` / `usou_estoque`), horas trabalhadas e anexos com **TcUploader 2.0**.
- **Atalhos Rápidos de Ação na OS**: Botões contextuais (**Consertar OS**, **Finalizar OS**, **Cancelar OS**) com exibição condicional conforme o status atual e perfil do usuário.
- **Trava de Finalização**: Impede finalizar a OS sem data de conserto ou enquanto houver orçamento pendente de decisão.
- **OS Press (`os_press`)**: Visualização consolidada com histórico/timeline amigável (com opção exibir/ocultar), diagnóstico, peças, anexos em modo leitura com carrossel/PDF e bloco de orçamento.

### 💰 Orçamentos, Tabelas de Preço & Portal Externo
- **Tabelas de Preço (`tabela_preco`) e Itens (`tabela_preco_item`)**: Cadastro de preços para produtos e peças, além de importação em massa via CSV/TXT (com modelo pronto para download e relatório linha a linha de eventuais erros).
- **Painel de Orçamentos (`painel_orcamentos`)**: Lista OSs aguardando orçamento com filtros por data, cálculo automático de mão de obra (`horas_tecnico × valor_hora` do posto) + peças selecionáveis, aplicação de desconto em `R$` ou `%` e geração de orçamento.
- **Bloco de Orçamento na OS & Impressão (`imprimir_orcamento`)**: Histórico completo de orçamentos vinculados à OS, aprovação interna (mediante nome e CPF) e versão formatada para impressão.
- **Acesso Externo Seguro (`externo/orcamento.php`)**: Link direto para o consumidor visualizar resumo da OS, defeitos constatados, peças e valores totais, exigindo validação do **CPF do consumidor** e verificação **anti-robô** antes de revelar os dados completos e permitir **Aprovar**, **Reprovar**, **Cancelar** ou imprimir.

### 🔧 Painel Técnico & Consulta Inteligente
- **Painel Técnico (`painel_tecnico`)**: Fila priorizada exibindo primeiramente OSs **Aguardando Análise** e **Aguardando Conserto** em layout de cards e tabela com filtros rápidos.
- **Consulta OS (`consulta_os`)**: Contadores dinâmicos clicáveis por status entre os filtros e a tabela de resultados para filtragem instantânea.

### 📦 Controle de Estoque (Modular)
- Entradas e saídas manuais (`cadastra_movimentacao`) e extrato de saldos (`consulta_estoque`) usando a stored function `fn_lanca_movimentacao_estoque`, com baixa controlada na OS apenas quando marcada a opção de baixar estoque na peça.

### 🛡️ Auditoria (Log Auditor Enriquecido) & UI Padronizada
- Trilha completa de `INSERT`, `UPDATE` e `DELETE` em `tbl_log_auditor` com tradução automática de chaves estrangeiras (`produto`, `peca`, `tecnico`, `tipo_atendimento`, `status_os`, `servico_realizado`, `tabela_preco`, `defeito_constatado`, `tipo_anexo`, etc.) para seus nomes legíveis.
- **Design Visual Uniforme**: Componentes quadrados (`border-radius: 0`), modal base reutilizável (`.app-modal`) com backdrop escurecido, dropdown padronizado (`plugins/actionDropdown`), tela de carregamento global (`carregando.js`) e **Modo Claro / Escuro** persistido.

---

## 🔐 Perfis de Acesso & Controle Centralizado

Todas as telas, menus da sidebar, ícones, assets e permissões são definidos em um único ponto centralizador: **`config/modulos.php`**, gerenciados por **`src/Auth/ControleAcesso.php`** com suporte a cache em disco.

| Perfil (`tbl_usuario`) | Escopo Principal |
| :--- | :--- |
| **Master** | Acesso irrestrito a todos os módulos, inclusive Gestão de Usuários, Configurações (`valor_hora`) e seleção de si mesmo como técnico na OS. |
| **Gerente** | Cadastros gerais, Estoque, Ordens de Serviço, Orçamentos na OS, Relatórios e aprovação interna. |
| **Financeiro** | Cadastros, Estoque, Consulta/Cadastro de OS, **Painel de Orçamentos**, aprovação/edição de orçamentos, Relatórios e Configurações (`valor_hora`). |
| **Técnico** | Painel Técnico, Consulta/Edição técnica de OS (sem visualizar blocos de consumidor e orçamento), Estoque e Dashboard (quando liberado). |

> Se um usuário acessar uma rota sem permissão, o sistema exibe o modal padronizado de acesso negado (`view/modal_sem_permissao.php`). No login, o sistema direciona automaticamente para a primeira tela liberada ao perfil; caso nenhuma tela esteja disponível, informa ao usuário e encerra a sessão com segurança.

---

## 🔄 Ciclo de Vida da OS (8 Status Automáticos)

Os status da Ordem de Serviço (`tbl_status_os`) são controlados diretamente no PostgreSQL pelas funções **`fn_status_os(p_os)`**, **`fn_os_status(p_os)`** e **`fn_os_status_historico(...)`** acionadas pelas triggers `trg_os_insert` e `trg_os_update`:

| Código (`tbl_status_os.codigo`) | Descrição | Condição de Transição |
| :--- | :--- | :--- |
| `aguardando_analise` | Aguardando Análise | OS aberta sem diagnóstico (`tbl_diagnostico`) ou sem peça lançada (`tbl_os_item`). |
| `aguardando_orcamento` | Aguardando Orçamento | OS possui diagnóstico (defeito constatado) e peça lançada, ainda sem orçamento vigente. |
| `aguardando_aprovacao` | Aguardando Aprovação | OS possui orçamento gerado aguardando decisão do cliente/aprovador. |
| `aguardando_conserto` | Aguardando Conserto | Orçamento da OS aprovado. |
| `aguardando_retirada` | Aguardando Retirada | OS marcada como consertada (`data_conserto` preenchida). |
| `finalizada_com_conserto` | Finalizada com Conserto | OS finalizada (`finalizada` preenchida) e com `data_conserto`. |
| `finalizada_sem_conserto` | Finalizada sem Conserto | OS finalizada sem `data_conserto`. |
| `cancelada` | Cancelada | OS cancelada (`cancelada` preenchida). |

Cada mudança real de status grava automaticamente um registro na timeline `tbl_os_status_historico` (evitando duplicidades no mesmo status).

---

## 📎 Plugin TcUploader 2.0 (Anexos & AWS S3-Ready)

O **TcUploader** é o plugin próprio de upload e visualização de anexos construído em `plugins/TcUploader/` com **Vanilla JS em português** (sem dependência de Shadowbox ou bibliotecas legadas) e camada de armazenamento desacoplada em `src/Storage/`.

### Estrutura do Plugin

```text
plugins/TcUploader/
├── tc_uploader.php              # Include principal + assinatura de regras + modais Bootstrap 5
├── uploader/                    # Engine do modal de upload (drag-and-drop + fila + QR Code mobile)
│   ├── tc_uploader_modal.css
│   └── tc_uploader_modal.js
└── box_uploader/                # Renderizador de cards/linhas + agrupamento + carrossel/players
    ├── tc_box_uploader.css
    └── tc_box_uploader.js
```

### Como Usar (`tc_uploader.php`)

```php
$tcUploader = [
    'bloco_id'                     => 'tcUploaderOs',
    'contexto'                     => 'os',
    'referencia_id'                => $osIdValido ? (string) $osIdValido : null,
    'hash_temp'                    => $hashTempOs,
    'extensoes'                    => ['.png', '.jpg', '.jpeg', '.webp', '.pdf', '.mp4', '.docx', '.xlsx'],
    'qtde_limite_anexo'            => 20,
    'qtde_limite_exibicao'         => 100,
    'botao_excluir'                => true,
    'modo_visualizacao'            => 'card',
    'agrupa_anexos_extensao'       => true,
    'permitir_trocar_visualizacao' => true,
    'somente_leitura'              => false,
    'titulo'                       => 'Anexos da Ordem de Serviço',
    'label_botao'                  => 'Anexar Arquivos',
    'tamanho_max_mb'               => 10,
];
include 'tc_uploader.php';
```

### Parâmetros Configuráveis do `$tcUploader`

| Chave | Tipo | Descrição |
| :--- | :--- | :--- |
| `bloco_id` | `string` | ID único do container HTML (permite vários blocos independentes na mesma página). |
| `contexto` | `string\|int` | Código (ex.: `'os'`) ou ID de `tbl_contexto_anexo`. |
| `referencia_id` | `?string` | ID do registro já salvo (ex.: número da OS) ou `null` para cadastro novo. |
| `hash_temp` | `?string` | Hash temporário para agrupar envios antes de existir `referencia_id` (vinculado via `TcUploader.vincularTemporarios()`). |
| `extensoes` | `array` | Lista branca de extensões aceitas (validada no frontend e no backend). |
| `qtde_limite_anexo` | `?int` | Limite máximo de anexos ativos permitidos nesse bloco (`null` = ilimitado). |
| `qtde_limite_exibicao` | `int` | Quantidade máxima exibida por carregamento (padrão `100`, com paginação *"Carregar mais"*). |
| `botao_excluir` | `bool` | Habilita inativação (`ativo = FALSE` em `tbl_tdocs`, preservando auditoria). |
| `modo_visualizacao` | `string` | Layout padrão das thumbs: `'card'`, `'linha'` (barrinha horizontal) ou `'compacto'`. |
| `permitir_trocar_visualizacao` | `bool` | Exibe botões no cabeçalho para alternar entre `card`, `linha` e `compacto`. |
| `somente_leitura` | `bool` | Oculta botão de upload e exclusão (ideal para `os_press` ou OS finalizada/cancelada). |
| `agrupa_anexos_extensao` | `bool` | Quando `true`, agrupa visualmente os anexos em blocos recolhíveis por extensão (`.PDF`, `.PNG`, `.MP4`...). |
| `tamanho_max_mb` | `int` | Tamanho máximo por arquivo em MB (teto de 50 MB). |
| `tipos_permitidos` | `array` | Lista opcional de códigos de `tbl_tipo_anexo` permitidos no select do modal. |
| `tipos_bloqueados_exclusao` | `array` | Códigos de `tbl_tipo_anexo` que não podem ser excluídos pelo usuário. |
| `exibir_botao_baixar` | `bool` | Exibe botão explícito **Baixar Original** no card e no modal visualizador. |

### Segurança & Performance do TcUploader
- **Token Assinado em Sessão (`$_SESSION['tc_uploader_cfg']`)**: Regras críticas (`extensoes`, `qtde_limite_anexo`, `somente_leitura`, `botao_excluir`, `tipos_bloqueados_exclusao`) são validadas no servidor a partir do token gerado no PHP, impedindo adulteração via DevTools.
- **Magic Bytes (`finfo_file`) + GD Check**: Confirma o MIME real do conteúdo e integridade de imagens antes de gravar, usando nomes físicos UUIDv4 em `/tmp/tdocs/`.
- **Upload pelo Celular via QR Code**: O modal gera um QR Code temporário (15 min) para tirar fotos ou escolher arquivos direto pelo smartphone (`externo/upload_celular.php`), atualizando as miniaturas no computador em tempo real.
- **Sem Download Automático ao Clicar**:
  - **Imagens**: Geram cache otimizado via PHP GD (`360px` para thumb, `1400px` para visualização) e abrem em **Carrossel com Zoom/Pan** e aviso explícito de que o original só é baixado no botão **Baixar Original**.
  - **PDFs**: Abrem em `<iframe>` dentro do próprio modal (`Content-Disposition: inline`).
  - **Vídeos / Áudios**: Exibem ícone grande na thumb e reproduzem sob demanda com suporte a HTTP `Range` (`206 Partial Content`), controles de velocidade (`0.5x`, `1.0x`, `1.5x`, `2.0x`) e interrupção limpa ao fechar ou trocar de slide.

> 📘 Documentação técnica completa (incluindo guia de integração com **`TdocsMirror.php` / AWS S3**): [DOCUMENTACAO_TCUPLOADER.md](plugins/TcUploader/DOCUMENTACAO_TCUPLOADER.md)

### Migração para AWS S3

O backend consulta apenas o campo `caminho` gravado em `tbl_tdocs` e delega leitura/escrita para `App\Storage\TdocsStorageInterface`:
- **Ambiente local**: `App\Storage\LocalTdocsStorage` (armazena em `/tmp/tdocs/`).
- **Ambiente AWS S3**: `App\Storage\S3TdocsStorage` (já estruturado com `putObject`, `copyObject`, `deleteObject`, `getObject` e `headObject`).

Para ativar S3 em produção, instale `aws/aws-sdk-php` via Composer e defina no `.env`:

```env
TDOCS_STORAGE_DRIVER=s3
TDOCS_S3_BUCKET=meu-bucket-anexos
TDOCS_S3_REGION=sa-east-1
TDOCS_S3_PREFIX=tdocs
```

---

## 🏗️ Arquitetura & Estrutura do Projeto

```text
ProjetoOS/
├── config/
│   └── modulos.php                  # Mapa único de módulos, telas, perfis, menus e imports CSS/JS
├── database/
│   ├── ProjetoOS.sql                # DDL completo das tabelas e dados iniciais
│   ├── migration_completa.sql       # Script incremental de evolução do schema
│   ├── funcao/                      # Stored functions PostgreSQL
│   │   ├── fn_lanca_movimentacao_estoque.sql
│   │   ├── fn_os_status.sql
│   │   ├── fn_os_status_historico.sql
│   │   ├── fn_retira_especiais.sql
│   │   └── fn_status_os.sql
│   └── triggers/                    # Triggers de OS (insert e update)
│       ├── trg_os_insert.sql
│       └── trg_os_update.sql
├── externo/                         # Portal público de orçamentos e upload mobile via QR Code
│   ├── ajax.php
│   ├── imprimir_orcamento.php
│   ├── orcamento.php
│   ├── upload_celular.php
│   └── upload_celular_ajax.php
├── plugins/
│   ├── actionDropdown/              # Plugin padrão de menu de ações em tabelas
│   ├── dataTable/                   # Wrapper DataTables responsivo (card no mobile)
│   ├── TcUploader/                  # TcUploader 2.0 (tc_uploader.php + uploader/ + box_uploader/)
│   └── flatpickr/                   # Seletores de data pt-BR
├── public/                          # Endpoints AJAX unificados e assets estáticos
│   ├── css/
│   ├── js/
│   ├── tdocs/ajax.php               # Upload, listagem paginada, vínculo, visualização GD/Range e download
│   └── ...                          # Pastas de módulo usando ajax.php + AjaxDispatcher
├── rotinas/
│   ├── apaga-temp-tdocs.php         # Purga temporários órfãos em /tmp/tdocs após 48h
│   └── derruba-sessao.php           # Expiração de sessões inativas
├── src/                             # Código-fonte PSR-4 (App\)
│   ├── Auth/                        # Autenticador, ControleAcesso e cache de permissões
│   ├── Controller/                  # Controladores de entrada
│   ├── Core/                        # Conexão Db e prepared statements
│   ├── Http/                        # AjaxDispatcher centralizado
│   ├── Model/                       # Modelos de domínio
│   ├── Repository/                  # Repositórios SQL 100% parametrizados + LogAuditor
│   ├── Response/                    # Padronizador de respostas JSON/HTTP
│   ├── Sanitizer/                   # Higienização e tipagem de parâmetros
│   ├── Service/                     # Regras de negócio, CEP, LogAuditor enriquecido, CSV
│   ├── Storage/                     # TdocsStorageInterface, LocalTdocsStorage, S3TdocsStorage, Factory
│   └── Validator/                   # Validators por entidade + helpers de campos obrigatórios
└── view/                            # Telas do sistema
    ├── componentes/                 # modal_base.php, bloco_orcamento_os.php
    ├── lupas/                       # lupa_produto.php, lupa_peca.php (com cadastro rápido)
    └── ...                          # Views operacionais, painéis e relatórios
```

---

## 💻 Stack Tecnológica

- **Backend**: PHP 8.1+ (PDO / `pgsql`, `gd`, `fileinfo`, `mbstring`, `json`, `curl`, PSR-4 via Composer).
- **Banco de Dados**: PostgreSQL 14+ com `JSONB` (auditoria e configurações do posto), `UUID`, stored functions e triggers de estado.
- **Frontend**: HTML5, CSS3 (design quadrado padronizado com tema Claro/Escuro), Bootstrap 5.3, AdminLTE v4, Vanilla JS (TcUploader), jQuery + jQuery UI, DataTables, Flatpickr e SweetAlert2.

---

## 🖥️ Telas do Sistema & Espaços para Prints

### 1. Página Inicial & Login
- **Arquivos**: `index.php`, `login.php`
- **Descrição**: Landing page institucional e autenticação por posto com redirecionamento automático para a primeira tela permitida ao perfil (ou bloqueio elegante caso o usuário não possua telas liberadas), além de registro de IP, provedor e ping em `tbl_ip_acesso`.

<img width="1829" height="966" alt="image" src="https://github.com/user-attachments/assets/6c573f36-99ec-4fd6-9381-6ab86fb73a11" />

<img width="1830" height="964" alt="image" src="https://github.com/user-attachments/assets/7c710e87-55d5-4961-b6a3-85dd5ad013ec" />

---

### 2. Dashboard Geral
- **Arquivo**: `view/menu.php`
- **Descrição**: Painel com indicadores gerenciais, gráficos Chart.js de evolução e resumo operacional do posto.

<img width="1834" height="970" alt="image" src="https://github.com/user-attachments/assets/5cd280cb-8c4e-4f30-89e1-7bc108347166" />

---

### 3. Gestão de Usuários & Perfis
- **Arquivo**: `view/usuario.php`
- **Descrição**: Cadastro exclusivo do perfil Master para criação e edição de usuários com atribuição dos perfis exclusivos (**Master**, **Gerente**, **Financeiro**, **Técnico**) e histórico em Log Auditor.

<img width="1832" height="968" alt="image" src="https://github.com/user-attachments/assets/715201f3-2172-4467-bb7d-ee8a727ab9a5" />

---

### 4. Cadastros Básicos (Clientes, Produtos, Peças, Lista Básica)
- **Arquivos**: `view/cliente.php`, `view/produto.php`, `view/peca.php`, `view/lista_basica.php`
- **Descrição**: Manutenção de clientes (com busca automática de CEP), produtos, peças e vínculo de Lista Básica (BOM) utilizando as lupas padronizadas por código ou descrição.

- **Cliente**
<img width="1832" height="969" alt="image" src="https://github.com/user-attachments/assets/a1ab7b89-6be5-4ba6-a52f-d8e46e72366e" />

- **Produto**
<img width="1836" height="969" alt="image" src="https://github.com/user-attachments/assets/b1822295-d726-447a-8ace-f3f55445c43b" />

---

### 5. Serviços Realizados, Tipos de Atendimento & Defeitos Constatados
- **Arquivos**: `view/servico_realizado.php`, `view/tipo_atendimento.php`, `view/defeito_constatado.php`
- **Descrição**: Parametrização dos serviços (incluindo flag `usa_estoque`), modalidades de atendimento e catálogo de defeitos constatados usados pelos técnicos no diagnóstico da OS (com inativação segura, sem exclusão física).

> 📸 **[Espaço para Print / Screenshot de Defeitos Constatados e Serviços]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Defeitos Constatados e Serviços" src="COLE_O_LINK_AQUI" /> -->

---

### 6. Tabela de Preços, Itens & Importação CSV/TXT em Massa
- **Arquivos**: `view/tabela_preco.php`, `view/tabela_preco_item.php`
- **Descrição**: Cadastro de tabelas comerciais do posto, precificação individual por Produto ou Peça via lupa e importador em massa de arquivos `.csv`/`.txt` (`produto_ou_peca;codigo;descricao;tabela;valor`) com download de arquivo modelo e retorno exato de erros por linha.

> 📸 **[Espaço para Print / Screenshot da Tabela de Preços e Upload CSV]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Tabela de Preços e Upload CSV" src="COLE_O_LINK_AQUI" /> -->

---

### 7. Cadastro de Ordem de Serviço, Diagnóstico, Peças & TcUploader
- **Arquivo**: `view/cadastra_os.php`
- **Descrição**: Tela completa com validação via `OsValidator` (asterisco vermelho nos campos obrigatórios), barra superior de atalhos (**Consertar OS**, **Finalizar OS**, **Cancelar OS**, **Logs**, **Visualizar**), bloco de Orçamento (Master/Financeiro/Gerente), lupa de produto com criação rápida, Defeito Reclamado + Diagnóstico (`tbl_diagnostico`), múltiplas linhas de peças editáveis com flag explícita de baixa no estoque e **TcUploader 2.0**.

> 📸 **[Espaço para Print / Screenshot do Cadastro de OS e TcUploader]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Cadastro de OS e TcUploader" src="COLE_O_LINK_AQUI" /> -->

---

### 8. Consulta de OS com Contadores Clicáveis por Status
- **Arquivo**: `view/consulta_os.php`
- **Descrição**: Pesquisa avançada com faixa de badges clicáveis resumindo os totais de cada um dos 8 status listados, permitindo filtrar instantaneamente a tabela e executar ações rápidas pelo dropdown padronizado.

> 📸 **[Espaço para Print / Screenshot da Consulta de OS]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Consulta de OS" src="COLE_O_LINK_AQUI" /> -->

---

### 9. Detalhes da OS (OS Press), Timeline & Bloco de Orçamento
- **Arquivo**: `view/os_press.php`
- **Descrição**: Ficha consolidada da OS com atalhos contextuais, bloco de orçamento (gerenciamento, aprovação e impressão), diagnóstico, peças com status de estoque, anexos em **TcUploader 2.0** (carrossel e visualizador de PDF no modal) e linha do tempo de mudanças de status.

> 📸 **[Espaço para Print / Screenshot da OS Press]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="OS Press" src="COLE_O_LINK_AQUI" /> -->

---

### 10. Painel Técnico
- **Arquivo**: `view/painel_tecnico.php`
- **Descrição**: Fila operacional com cards resumo no padrão AdminLTE e listagem priorizada para técnicos iniciarem análises (`aguardando_analise`) e executarem consertos aprovados (`aguardando_conserto`).

> 📸 **[Espaço para Print / Screenshot do Painel Técnico]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Painel Técnico" src="COLE_O_LINK_AQUI" /> -->

---

### 11. Painel de Orçamentos & Impressão
- **Arquivos**: `view/painel_orcamentos.php`, `view/imprimir_orcamento.php`
- **Descrição**: Lista OSs no status `aguardando_orcamento` com filtro de datas e modal interativo que calcula automaticamente `horas_tecnico × valor_hora` + peças selecionadas conforme tabela de preço, permitindo desconto (`R$` ou `%`) e geração/impressão do orçamento.

> 📸 **[Espaço para Print / Screenshot do Painel de Orçamentos]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Painel de Orçamentos" src="COLE_O_LINK_AQUI" /> -->

---

### 12. Portal Externo do Cliente (Aprovação / Reprovação com CPF)
- **Arquivos**: `externo/orcamento.php`, `externo/imprimir_orcamento.php`
- **Descrição**: Página pública responsiva para o consumidor consultar e decidir sobre o orçamento da OS via link direto. Libera valores, defeitos constatados e peças somente após validação do CPF do consumidor da OS e verificação anti-robô, oferecendo ações de **Aprovar**, **Reprovar**, **Cancelar** e **Imprimir**.

> 📸 **[Espaço para Print / Screenshot do Portal Externo de Orçamento]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Portal Externo de Orçamento" src="COLE_O_LINK_AQUI" /> -->

---

### 13. Estoque (Movimentação & Consulta de Saldos)
- **Arquivos**: `view/cadastra_movimentacao.php`, `view/consulta_estoque.php`
- **Descrição**: Lançamento de entradas/saídas e consulta de saldos e extratos com cards de totalização.

> 📸 **[Espaço para Print / Screenshot do Controle de Estoque]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Controle de Estoque" src="COLE_O_LINK_AQUI" /> -->

---

### 14. Configurações (Valor Hora)
- **Arquivo**: `view/valor_hora.php`
- **Descrição**: Tela dedicada para perfis Master e Financeiro definirem o valor padrão da hora técnica do posto (`tbl_posto.valor_hora`), utilizado como base nos cálculos de orçamento.

> 📸 **[Espaço para Print / Screenshot da Configuração de Valor Hora]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Configuração de Valor Hora" src="COLE_O_LINK_AQUI" /> -->

---

### 15. Relatório Avançado de Clientes & Exportação CSV
- **Arquivo**: `view/relatorio_cliente.php`
- **Descrição**: Filtros dinâmicos de base de clientes com exportação CSV protegida contra *CSV Formula Injection*.

> 📸 **[Espaço para Print / Screenshot do Relatório de Clientes]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Relatório de Clientes" src="COLE_O_LINK_AQUI" /> -->

---

### 16. Modais Base, Lupas com Cadastro Rápido, Log Auditor & Modo Escuro
- **Arquivos**: `view/componentes/modal_base.php`, `view/lupas/lupa_produto.php`, `view/lupas/lupa_peca.php`, `view/modal_log.php`, `public/js/layout.js`
- **Descrição**: Modais Bootstrap 5 padronizados em design quadrado, lupas de produto e peça com busca por código/descrição e criação rápida de novo item no próprio modal, Log Auditor com tradução de IDs para descrições legíveis e alternância completa entre tema claro e escuro.

> 📸 **[Espaço para Print / Screenshot das Lupas, Log Auditor e Modo Escuro]**  
> _Cole o link do print abaixo:_
<!-- <img width="1920" alt="Lupas, Log Auditor e Modo Escuro" src="COLE_O_LINK_AQUI" /> -->

---

## ⚙️ Instalação e Configuração

### Pré-requisitos
- **PHP 8.1** ou superior com extensões: `pdo`, `pdo_pgsql`, `pgsql`, `gd`, `fileinfo`, `json`, `mbstring`, `curl`.
- **PostgreSQL 14+**.
- **Composer 2.x**.
- Servidor web **Apache** (com `mod_rewrite` habilitado) ou **Nginx**.

### Passo a Passo

1. **Clonar o Repositório**:
   ```bash
   git clone https://github.com/Erik-Zaros/ProjetoOS.git /var/www/html/ProjetoOS
   cd /var/www/html/ProjetoOS
   ```

2. **Instalar Dependências via Composer**:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. **Configurar as Variáveis de Ambiente**:
   ```bash
   cp .env.exemple .env
   nano .env
   ```
   Exemplo de configuração:
   ```env
   DB_HOST=localhost
   DB_NAME=projeto_os
   DB_USER=seu_usuario_postgres
   DB_PASS=sua_senha_segura
   TDOCS_STORAGE_DRIVER=local
   ```

4. **Criar e Estruturar a Base de Dados**:
   ```bash
   createdb -U postgres projeto_os

   # Schema completo (instalação nova)
   psql -U postgres -d projeto_os -f database/ProjetoOS.sql

   # Funções e Triggers
   psql -U postgres -d projeto_os -f database/funcao/fn_retira_especiais.sql
   psql -U postgres -d projeto_os -f database/funcao/fn_lanca_movimentacao_estoque.sql
   psql -U postgres -d projeto_os -f database/funcao/fn_status_os.sql
   psql -U postgres -d projeto_os -f database/funcao/fn_os_status.sql
   psql -U postgres -d projeto_os -f database/funcao/fn_os_status_historico.sql
   psql -U postgres -d projeto_os -f database/triggers/trg_os_insert.sql
   psql -U postgres -d projeto_os -f database/triggers/trg_os_update.sql
   ```
   > Para bases já existentes em versão anterior, execute também `database/migration_completa.sql` antes das funções e triggers.

5. **Permissões de Diretórios**:
   Garanta permissão de escrita ao servidor web para anexos (`TcUploader`), miniaturas e cache de permissões/CEP:
   ```bash
   sudo mkdir -p /tmp/tdocs/.cache_thumbs /mnt/temporario/cache
   sudo chown -R www-data:www-data /tmp/tdocs /mnt/temporario/cache
   sudo chmod -R 775 /tmp/tdocs /mnt/temporario/cache
   ```

---

## ⏱️ Rotinas Automatizadas (Cron Jobs)

Configure no `crontab` do servidor (`sudo crontab -e`):

```cron
# Expiração periódica de sessões inativas (a cada 1 hora)
0 * * * * php /var/www/html/ProjetoOS/rotinas/derruba-sessao.php >> /var/log/projetoos_sessao.log 2>&1

# Purga de anexos temporários órfãos em /tmp/tdocs após 48h (diariamente às 03:00)
0 3 * * * php /var/www/html/ProjetoOS/rotinas/apaga-temp-tdocs.php >> /var/log/projetoos_tdocs.log 2>&1
```

---

## 🔒 Segurança & Boas Práticas

- **Prepared Statements & Sanitizer**: Consultas 100% parametrizadas em `BaseRepository` e tipagem/limpeza de entrada via `App\Sanitizer\Sanitizer` no `AjaxDispatcher`.
- **Validação Centralizada**: `App\Validator` valida campos obrigatórios no backend mantendo espelho visual nos formulários.
- **Upload Blindado (TcUploader 2.0)**: Validação por lista branca + magic bytes (`finfo_file`) + `getimagesize`, nomes UUIDv4, bloqueio de path traversal, assinatura de configuração na sessão e headers `X-Content-Type-Options: nosniff`.
- **Proteção contra CSV Injection**: Sanitização de fórmulas em exportações CSV.
- **Trilha de Auditoria Completa**: Snapshots `JSONB` em `tbl_log_auditor` com tradução automática de IDs para descrições no modal de auditoria.

---

## 👨‍💻 Autor

Desenvolvido por **Erik Delanda Zaros**.

Para dúvidas, sugestões ou suporte técnico, entre em contato através do GitHub:  
👉 **[Erik-Zaros](https://github.com/Erik-Zaros)**
