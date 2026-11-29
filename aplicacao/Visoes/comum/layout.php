<?php
/**
 * Layout comum a todas as telas: barra lateral (menu) recolhível, barra do
 * topo com o título e a área de conteúdo.
 *
 * Variáveis esperadas:
 *   $titulo    título da página (aba do navegador e barra do topo)
 *   $conteudo  HTML da tela, já montado
 *   $mensagem  aviso vindo da página anterior, ou null
 *              (['texto' => ..., 'tipo' => 'sucesso' ou 'erro'], do Controlador::renderizar)
 *
 * Estilo com Tailwind CSS + daisyUI (componentes prontos: btn, input, table...)
 * e ícones com Lucide, todos pelo CDN (precisam de internet).
 * As cores dos componentes vêm do tema "solar", definido no <head>.
 *
 * Barra lateral:
 *   - no computador (tela md ou maior), encolhe para mostrar só os ícones;
 *   - no celular, fica escondida e abre por cima do conteúdo;
 *   - no computador, a escolha (aberta ou recolhida) fica guardada no
 *     navegador (localStorage) e vale para as próximas páginas.
 */

// Itens do menu: 'pagina da URL' => [rótulo, ícone do Lucide]
$itensMenu = [
    'inicio'          => ['Início', 'house'],
    'obras'           => ['Obras', 'hard-hat'],
    'clientes'        => ['Clientes', 'users'],
    'engenheiros'     => ['Engenheiros', 'user-cog'],
    'equipamentos'    => ['Equipamentos', 'zap'],
    'fabricantes'     => ['Fabricantes', 'factory'],
    'concessionarias' => ['Concessionárias', 'building-2'],
    'cidades'         => ['Cidades', 'map-pin'],
    'relatorios'      => ['Relatórios', 'file-text'],
];

// Página aberta, para destacar o item no menu.
$paginaAtual = $_GET['pagina'] ?? 'inicio';
?>
<!doctype html>
<html lang="pt-BR" data-theme="solar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titulo ?? 'Início') ?> | Gestão Fotovoltaica</title>

    <!-- daisyUI: classes de componentes (btn, input, table, alert...) feitas com Tailwind. -->
    <link href="https://cdn.jsdelivr.net/npm/daisyui@5.7.50/daisyui.css" rel="stylesheet">

    <style>
        /* Tema "solar" do daisyUI, ativado pelo data-theme="solar" do <html>.
           Cada variável é uma cor que os componentes usam (ex.: btn-primary usa
           --color-primary). Os valores são as mesmas cores do Tailwind que o
           sistema já usa, para o visual continuar igual. */
        [data-theme="solar"] {
            color-scheme: light;

            /* Fundos e texto */
            --color-base-100: oklch(100% 0 0);             /* white: caixas, tabelas, campos */
            --color-base-200: oklch(96.8% 0.007 247.896);  /* slate-100: fundo da página */
            --color-base-300: oklch(92.9% 0.013 255.508);  /* slate-200: bordas */
            --color-base-content: oklch(27.9% 0.041 260.031); /* slate-800: texto */

            /* Cor principal: o âmbar do sol (botões Salvar, Novo...) */
            --color-primary: oklch(82.8% 0.189 84.429);         /* amber-400 */
            --color-primary-content: oklch(20.8% 0.042 265.755); /* slate-900: texto sobre o âmbar */

            --color-secondary: oklch(37.2% 0.044 257.287);       /* slate-700 */
            --color-secondary-content: oklch(98.4% 0.003 247.858);
            --color-accent: oklch(87.9% 0.169 91.605);           /* amber-300 */
            --color-accent-content: oklch(20.8% 0.042 265.755);
            --color-neutral: oklch(20.8% 0.042 265.755);         /* slate-900: barra lateral */
            --color-neutral-content: oklch(86.9% 0.022 252.894); /* slate-300 */

            /* Avisos */
            --color-info: oklch(58.8% 0.158 241.966);    /* sky-600 */
            --color-info-content: oklch(100% 0 0);
            --color-success: oklch(59.6% 0.145 163.225); /* emerald-600 */
            --color-success-content: oklch(100% 0 0);
            --color-warning: oklch(76.9% 0.188 70.08);   /* amber-500 */
            --color-warning-content: oklch(20.8% 0.042 265.755);
            --color-error: oklch(57.7% 0.245 27.325);    /* red-600 */
            --color-error-content: oklch(100% 0 0);

            /* Cantos e tamanhos (iguais ao rounded-md / rounded-lg de hoje) */
            --radius-selector: 0.375rem; /* checkbox, toggle, badge */
            --radius-field: 0.375rem;    /* botões e campos */
            --radius-box: 0.5rem;        /* caixas, cards, modais */
            --size-selector: 0.25rem;
            --size-field: 0.25rem;
            --border: 1px;
            --depth: 0;  /* 0 = sem sombra/relevo nos botões (visual reto, como hoje) */
            --noise: 0;
        }

        /* Campo com foco (cursor dentro): contorno âmbar em vez do escuro padrão.
           O daisyUI desenha o contorno com a variável --input-color. */
        .input:focus,
        .input:focus-within,
        .select:focus,
        .select:focus-within {
            --input-color: var(--color-primary);
        }
    </style>

    <script>
        // Aplica o estado salvo antes de a tela ser desenhada,
        // para a barra lateral não "piscar" aberta e depois recolher.
        try {
            if (localStorage.getItem('menu') === 'recolhido') {
                document.documentElement.dataset.menu = 'recolhido';
            }
        } catch (erro) {}
    </script>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.1.0"></script>
    <style type="text/tailwindcss">
        /* recolhido: vale quando o <html> tem data-menu="recolhido" */
        @custom-variant recolhido (&:where([data-menu=recolhido] *));
        /* aberto: vale quando o <html> tem data-mobile="aberto" (menu aberto no celular) */
        @custom-variant aberto (&:where([data-mobile=aberto] *));

        /* O Tailwind 4 deixa os <button> com o cursor de seta; aqui todos
           os botões (excluir, salvar, menu...) mostram a mãozinha. */
        @layer base {
            button:not(:disabled) {
                cursor: pointer;
            }
        }
    </style>

    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
</head>
<!-- bg-base-200 / text-base-content: cores do tema (fundo cinza-claro e texto escuro) -->
<body class="bg-base-200 text-base-content antialiased">
<div class="min-h-screen md:flex">

    <!-- Fundo escuro atrás do menu, só no celular -->
    <div id="fundo-menu" class="fixed inset-0 z-30 hidden bg-black/40 aberto:block md:hidden"></div>

    <!-- Barra lateral. bg-neutral / text-neutral-content: o azul-escuro do tema.
         O abrir/recolher continua com as variantes "aberto" e "recolhido" (e o JS no fim da página). -->
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-neutral text-neutral-content transition-all duration-200
                  aberto:translate-x-0
                  md:sticky md:top-0 md:h-screen md:translate-x-0 md:recolhido:w-16">

        <div class="flex h-14 shrink-0 items-center gap-3 border-b border-white/10 px-4">
            <i data-lucide="sun" class="size-6 shrink-0 text-primary"></i>
            <span class="whitespace-nowrap font-semibold text-white md:recolhido:hidden">Gestão Fotovoltaica</span>
        </div>

        <nav class="flex-1 overflow-y-auto overflow-x-hidden">
            <!-- menu: lista de navegação do daisyUI (um <li> por item).
                 As duas variáveis trocam a cor do item ativo (menu-active) para o âmbar do tema. -->
            <ul class="menu w-full gap-1 [--menu-active-bg:var(--color-primary)] [--menu-active-fg:var(--color-primary-content)]">
                <?php foreach ($itensMenu as $pagina => [$rotulo, $icone]): ?>
                    <li>
                        <a
                            href="index.php?pagina=<?= $pagina ?>"
                            title="<?= $rotulo ?>"
                            class="gap-3 whitespace-nowrap py-2 <?= $pagina === $paginaAtual
                                ? 'menu-active font-semibold'
                                : 'hover:bg-white/10 hover:text-white' ?>"
                        >
                            <i data-lucide="<?= $icone ?>" class="size-5 shrink-0"></i>
                            <span class="md:recolhido:hidden"><?= $rotulo ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </aside>

    <!-- Barra do topo e conteúdo -->
    <div class="flex min-w-0 flex-1 flex-col">
        <!-- navbar: barra do daisyUI. min-h-14: mesma altura do topo da barra lateral. -->
        <header class="navbar sticky top-0 z-20 min-h-14 gap-3 border-b border-base-300 bg-base-100 px-4">
            <!-- btn-ghost: botão sem fundo; btn-square: quadrado, do tamanho do ícone -->
            <button
                id="botao-menu"
                type="button"
                aria-label="Abrir ou recolher o menu"
                class="btn btn-ghost btn-square btn-sm"
            >
                <i data-lucide="panel-left" class="size-5"></i>
            </button>
            <h1 class="text-lg font-semibold"><?= htmlspecialchars($titulo ?? 'Início') ?></h1>
        </header>

        <main class="flex-1 p-4 md:p-6">
            <?php if (!empty($mensagem)): ?>
                <?php $ehErro = $mensagem['tipo'] === 'erro'; ?>
                <!-- Aviso da página anterior. alert-soft: fundo clarinho com o texto na cor do aviso;
                     alert-success (verde) ou alert-error (vermelho). -->
                <div
                    id="aviso"
                    role="alert"
                    class="alert alert-soft mb-4 <?= $ehErro ? 'alert-error' : 'alert-success' ?>"
                >
                    <i data-lucide="<?= $ehErro ? 'circle-alert' : 'circle-check' ?>" class="size-4 shrink-0"></i>
                    <span><?= htmlspecialchars($mensagem['texto']) ?></span>
                    <button
                        id="fechar-aviso"
                        type="button"
                        aria-label="Fechar aviso"
                        class="btn btn-ghost btn-square btn-xs"
                    >
                        <i data-lucide="x" class="size-4"></i>
                    </button>
                </div>
            <?php endif; ?>

            <?= $conteudo ?? '' ?>
        </main>

        <footer class="px-6 py-4 text-center text-xs text-base-content/60">
            Gestão Fotovoltaica · Trabalho final de Banco de Dados
        </footer>
    </div>
</div>

<script>
    // Troca as tags <i data-lucide="..."> pelos ícones (SVG).
    lucide.createIcons();

    const raiz = document.documentElement;

    document.getElementById('botao-menu').addEventListener('click', function () {
        if (window.matchMedia('(min-width: 768px)').matches) {
            // Computador: alterna entre aberta e recolhida e guarda a escolha.
            const recolher = raiz.dataset.menu !== 'recolhido';

            if (recolher) {
                raiz.dataset.menu = 'recolhido';
            } else {
                delete raiz.dataset.menu;
            }

            try {
                localStorage.setItem('menu', recolher ? 'recolhido' : 'aberto');
            } catch (erro) {}
        } else {
            // Celular: abre ou fecha o menu por cima do conteúdo.
            if (raiz.dataset.mobile === 'aberto') {
                delete raiz.dataset.mobile;
            } else {
                raiz.dataset.mobile = 'aberto';
            }
        }
    });

    // No celular, tocar no fundo escuro fecha o menu.
    document.getElementById('fundo-menu').addEventListener('click', function () {
        delete raiz.dataset.mobile;
    });

    // O "×" do aviso tira a caixa da tela. Só existe quando há aviso, por isso o if.
    const botaoFecharAviso = document.getElementById('fechar-aviso');

    if (botaoFecharAviso) {
        botaoFecharAviso.addEventListener('click', function () {
            document.getElementById('aviso').remove();
        });
    }
</script>
</body>
</html>
