<?php
/**
 * Visão da página inicial.
 *
 * É só o miolo da página: o Controlador::renderizar() coloca este HTML
 * dentro do layout (menu, barra do topo e rodapé).
 */

// Atalhos para as partes principais do sistema:
// 'pagina da URL' => [título, descrição, ícone do Lucide]
$atalhos = [
    'obras'        => ['Obras', 'Instalações, status e equipamentos de cada obra.', 'hard-hat'],
    'clientes'     => ['Clientes', 'Pessoas físicas e jurídicas atendidas.', 'users'],
    'equipamentos' => ['Equipamentos', 'Painéis, inversores e demais itens do catálogo.', 'zap'],
    'relatorios'   => ['Relatórios', 'Consultas e resumos sobre as obras.', 'file-text'],
];
?>
<section class="mb-6">
    <h2 class="text-2xl font-semibold">Bem-vindo à Gestão Fotovoltaica</h2>
    <p class="mt-1 text-base-content/70">
        Sistema para acompanhar obras de energia solar: clientes, engenheiros,
        equipamentos e concessionárias. Escolha uma área abaixo ou use o menu ao lado.
    </p>
</section>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <?php foreach ($atalhos as $pagina => [$tituloAtalho, $descricao, $icone]): ?>
        <!-- card do daisyUI. group: o hover no card inteiro muda a cor do ícone (group-hover) -->
        <a
            href="index.php?pagina=<?= $pagina ?>"
            class="card group border border-base-300 bg-base-100 shadow-sm transition hover:border-primary hover:shadow-md"
        >
            <div class="card-body">
                <!-- Ícone num quadrado âmbar clarinho (primary/20), que fica âmbar forte no hover -->
                <div class="mb-1 inline-flex w-fit rounded-field bg-primary/20 p-2 group-hover:bg-primary group-hover:text-primary-content">
                    <i data-lucide="<?= $icone ?>" class="size-6"></i>
                </div>
                <h3 class="card-title text-base"><?= $tituloAtalho ?></h3>
                <p class="text-sm text-base-content/70"><?= $descricao ?></p>
            </div>
        </a>
    <?php endforeach; ?>
</div>
