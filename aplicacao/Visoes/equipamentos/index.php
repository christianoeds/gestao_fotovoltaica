<?php
/**
 * Visão da listagem de equipamentos.
 *
 * Variáveis recebidas do EquipamentoControlador::index():
 *   $equipamentos  lista de equipamentos; cada um com 'id', 'fabricante_id', 'fabricante',
 *                  'tipo', 'modelo', 'potenciaW', 'precoAtual' e 'garantiaAnos'
 *   $busca         texto do filtro pelo modelo ou pelo fabricante ('' quando não há filtro)
 *
 * Componentes do daisyUI usados: input (campo de busca), btn (botões), badge, card e table.
 */

/** @var array $equipamentos */
/** @var string $busca */

$filtrando = $busca !== '';
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-base-content/70">
        <?= count($equipamentos) ?> equipamento(s) <?= $filtrando ? 'encontrado(s)' : 'cadastrado(s)' ?>
    </p>

    <div class="flex flex-wrap items-center gap-2">
        <!-- Filtro: formulário GET, a busca vai na URL (?pagina=equipamentos&busca=...) -->
        <form method="get" action="index.php" role="search" class="flex items-center gap-2">
            <!-- O GET troca toda a URL pelos campos do formulário; sem este campo, perderia o pagina=equipamentos. -->
            <input type="hidden" name="pagina" value="equipamentos">

            <!-- input do daisyUI: o <label> é a "caixa" do campo, com o ícone, o texto e o × dentro dela.
                 Clicar em qualquer parte da caixa coloca o cursor no campo. -->
            <label class="input w-56">
                <!-- shrink-0: o campo ocupa 100% da caixa e, sem isto, espreme o ícone -->
                <i data-lucide="search" class="size-4 shrink-0 opacity-50"></i>
                <!-- O modelo procura o texto no modelo E no nome do fabricante.
                     Texto de exemplo curto para caber no celular ao lado do "Filtrar";
                     o aria-label, lido pelos leitores de tela, tem a frase completa. -->
                <input
                    type="text"
                    name="busca"
                    value="<?= htmlspecialchars($busca) ?>"
                    placeholder="Modelo ou fabricante"
                    aria-label="Buscar equipamento por modelo ou fabricante"
                >
                <?php if ($filtrando): ?>
                    <a
                        href="index.php?pagina=equipamentos"
                        title="Limpar filtro"
                        aria-label="Limpar filtro"
                        class="btn btn-ghost btn-square btn-xs"
                    >
                        <i data-lucide="x" class="size-4"></i>
                    </a>
                <?php endif; ?>
            </label>

            <!-- O btn sem cor tem o mesmo fundo da página; bg-base-100 + borda o deixam branco com contorno. -->
            <button
                type="submit"
                class="btn border-base-300 bg-base-100 hover:bg-base-200"
            >
                <i data-lucide="filter" class="size-4"></i>
                Filtrar
            </button>
        </form>

        <!-- btn-primary: a cor principal do tema (âmbar) -->
        <a
            href="index.php?pagina=equipamentos&acao=criar"
            class="btn btn-primary"
        >
            <i data-lucide="plus" class="size-4"></i>
            Novo equipamento
        </a>
    </div>
</div>

<?php if (empty($equipamentos)): ?>

    <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-8 text-center text-base-content/60">
        <?php if ($filtrando): ?>
            Nenhum equipamento encontrado para "<?= htmlspecialchars($busca) ?>".
        <?php else: ?>
            Nenhum equipamento cadastrado.
        <?php endif; ?>
    </div>

<?php else: ?>

    <!-- overflow-x-auto: no celular, se não couber, a tabela rola para o lado -->
    <div class="overflow-x-auto">
        <!-- card do daisyUI: caixa branca com cantos arredondados e sombra.
             card-xs: versão compacta (menos espaço interno no card-body). -->
        <div class="card w-full bg-base-100 card-xs shadow-sm">
            <div class="card-body">
                <!-- table do daisyUI: espaçamento das células e linha separando as fileiras -->
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tipo</th>
                            <th>Fabricante</th>
                            <th>Modelo</th>
                            <!-- text-right: números alinhados à direita, para as casas ficarem uma embaixo da outra -->
                            <th class="text-right">Potência</th>
                            <th class="text-right">Preço</th>
                            <th class="text-right">Garantia</th>
                            <th class="w-px whitespace-nowrap">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($equipamentos as $equipamento): ?>
                            <tr>
                                <td><?= (int) $equipamento['id'] ?></td>
                                <td>
                                    <!-- badge do daisyUI: etiqueta pequena e arredondada.
                                         TIPOS traduz o valor gravado ('string_box') para o texto da tela ('String box'). -->
                                    <span class="badge badge-soft whitespace-nowrap">
                                        <?= htmlspecialchars(Equipamento::TIPOS[$equipamento['tipo']] ?? $equipamento['tipo']) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap"><?= htmlspecialchars($equipamento['fabricante']) ?></td>
                                <td><?= htmlspecialchars($equipamento['modelo']) ?></td>
                                <!-- tabular-nums: todos os algarismos com a mesma largura, para as colunas de números alinharem -->
                                <td class="whitespace-nowrap text-right tabular-nums">
                                    <?php if ($equipamento['potenciaW'] === null): ?>
                                        <!-- Sem potência (estrutura, string box, cabo): um traço apagado -->
                                        <span class="text-base-content/40">—</span>
                                    <?php else: ?>
                                        <!-- number_format(valor, casas, vírgula, ponto de milhar): 25000 → "25.000" -->
                                        <?= number_format($equipamento['potenciaW'], 0, ',', '.') ?> W
                                    <?php endif; ?>
                                </td>
                                <!-- O banco devolve o preço como texto com ponto ("16500.00"); aqui vira "R$ 16.500,00" -->
                                <td class="whitespace-nowrap text-right tabular-nums">
                                    R$ <?= number_format((float) $equipamento['precoAtual'], 2, ',', '.') ?>
                                </td>
                                <td class="whitespace-nowrap text-right tabular-nums">
                                    <?php if ((int) $equipamento['garantiaAnos'] === 0): ?>
                                        <span class="text-base-content/40">Sem garantia</span>
                                    <?php else: ?>
                                        <!-- "1 ano" no singular, "12 anos" no plural -->
                                        <?= (int) $equipamento['garantiaAnos'] ?> <?= (int) $equipamento['garantiaAnos'] === 1 ? 'ano' : 'anos' ?>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="flex gap-2">
                                        <!-- btn-square btn-sm: botão quadrado pequeno, só com o ícone.
                                             btn-ghost tira o fundo; a borda e o hover âmbar vêm das classes do Tailwind. -->
                                        <a
                                            href="index.php?pagina=equipamentos&acao=editar&id=<?= (int) $equipamento['id'] ?>"
                                            title="Editar"
                                            aria-label="Editar <?= htmlspecialchars($equipamento['modelo']) ?>"
                                            class="btn btn-square btn-sm btn-ghost border-base-300 hover:border-primary hover:bg-primary/20"
                                        >
                                            <i data-lucide="pencil" class="size-4"></i>
                                        </a>

                                        <!-- Excluir altera dados: é um formulário POST, não um link.
                                             Antes de enviar, o navegador pede confirmação com o texto do data-confirmar. -->
                                        <form
                                            method="post"
                                            action="index.php?pagina=equipamentos&acao=excluir&id=<?= (int) $equipamento['id'] ?>"
                                            data-confirmar="Excluir o equipamento <?= htmlspecialchars($equipamento['fabricante'] . ' ' . $equipamento['modelo']) ?>?"
                                            onsubmit="return confirm(this.dataset.confirmar)"
                                        >
                                            <!-- Mesmo botão do editar, com o hover vermelho (cor "error" do tema) -->
                                            <button
                                                type="submit"
                                                title="Excluir"
                                                aria-label="Excluir <?= htmlspecialchars($equipamento['modelo']) ?>"
                                                class="btn btn-square btn-sm btn-ghost border-base-300 hover:border-error hover:bg-error/10 hover:text-error"
                                            >
                                                <i data-lucide="trash-2" class="size-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php endif; ?>
