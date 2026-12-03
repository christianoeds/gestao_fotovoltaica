<?php
/**
 * Visão da lista de relatórios (UC11, passo 2): cada relatório com o título e
 * uma frase explicando o que ele mostra. Clicar num relatório abre o resultado.
 *
 * Variáveis recebidas do RelatorioControlador::index():
 *   $relatorios  a constante RELATORIOS do controlador: chave da URL => dados do relatório
 *                ('rf', 'tipo', 'titulo', 'descricao', 'parametro'...)
 *
 * Os relatórios aparecem agrupados pelo tipo de consulta (junção, agrupamento,
 * datas e aninhada), na ordem do 03_consultas.sql.
 *
 * Esta visão roda no mesmo escopo do layout: nenhuma variável daqui usa os nomes
 * que ele usa ($titulo, $conteudo, $mensagem, $pagina, $icone...).
 *
 * Componentes do daisyUI usados: card e badge.
 */

/** @var array $relatorios */

// Um ícone do Lucide e uma frase para cada tipo de consulta.
$tipos = [
    'Junção'      => ['link', 'Juntam várias tabelas para mostrar os dados lado a lado.'],
    'Agrupamento' => ['layers', 'Somam ou contam os dados por grupo.'],
    'Datas'       => ['calendar-days', 'Calculam prazos e dias a partir das datas.'],
    'Aninhada'    => ['list-tree', 'Usam uma consulta dentro de outra.'],
];

// Agrupa os relatórios pelo tipo: tipo => [chave => relatório, ...].
$relatoriosPorTipo = [];

foreach ($relatorios as $chaveRelatorio => $relatorio) {
    $relatoriosPorTipo[$relatorio['tipo']][$chaveRelatorio] = $relatorio;
}
?>
<p class="mb-6 text-sm text-base-content/70">
    Escolha um relatório para ver o resultado. Os que têm
    <span class="badge badge-primary badge-sm">
        <i data-lucide="sliders-horizontal" class="size-3"></i>
        parâmetro
    </span>
    pedem um valor antes de gerar.
</p>

<div class="space-y-8">
    <?php foreach ($relatoriosPorTipo as $tipo => $relatoriosDoTipo): ?>
        <section>
            <!-- Título do grupo: o ícone, o tipo e a frase que explica o tipo -->
            <div class="mb-3 flex items-center gap-2">
                <i data-lucide="<?= $tipos[$tipo][0] ?? 'file-text' ?>" class="size-5 text-base-content/60"></i>
                <h2 class="text-lg font-semibold"><?= htmlspecialchars($tipo) ?></h2>
                <span class="text-sm text-base-content/60">· <?= $tipos[$tipo][1] ?? '' ?></span>
            </div>

            <!-- Os cartões: um por linha no celular, dois a partir de "md", três a partir de "xl" -->
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($relatoriosDoTipo as $chaveRelatorio => $relatorio): ?>
                    <!-- O cartão inteiro é o link (mesmo estilo dos atalhos do início).
                         group: o hover no cartão muda a cor da seta (group-hover). -->
                    <a
                        href="index.php?pagina=relatorios&acao=ver&relatorio=<?= urlencode($chaveRelatorio) ?>"
                        class="card group border border-base-300 bg-base-100 shadow-sm transition hover:border-primary hover:shadow-md"
                    >
                        <div class="card-body gap-2">
                            <div class="flex items-center gap-2">
                                <!-- O requisito funcional, para ligar a tela à documentação -->
                                <span class="badge badge-ghost badge-sm"><?= htmlspecialchars($relatorio['rf']) ?></span>

                                <?php if ($relatorio['parametro'] !== null): ?>
                                    <!-- UC11, A1: este relatório pede um valor -->
                                    <span class="badge badge-primary badge-sm">
                                        <i data-lucide="sliders-horizontal" class="size-3"></i>
                                        parâmetro
                                    </span>
                                <?php endif; ?>

                                <!-- ms-auto: empurra a seta para a direita -->
                                <i
                                    data-lucide="arrow-right"
                                    class="ms-auto size-4 text-base-content/30 transition group-hover:text-primary"
                                ></i>
                            </div>

                            <h3 class="card-title text-base"><?= htmlspecialchars($relatorio['titulo']) ?></h3>
                            <p class="text-sm text-base-content/70"><?= htmlspecialchars($relatorio['descricao']) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>
