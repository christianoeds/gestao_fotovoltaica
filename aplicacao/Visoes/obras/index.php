<?php
/**
 * Visão da listagem de obras.
 *
 * Variáveis recebidas do ObraControlador::index():
 *   $obras  lista de obras (Obra::listar()); cada uma com as colunas da tabela obra e
 *           'cliente', 'engenheiro', 'crea', 'concessionaria' (a sigla), 'cidade', 'uf',
 *           'potenciaKwp', 'diasHomologacao', 'atrasada' (1 ou 0) e 'diasAtraso'
 *   $busca  texto do filtro pelo cliente, engenheiro, cidade ou número da UC ('' quando não há filtro)
 *
 * Componentes do daisyUI usados: input (campo de busca), btn (botões), badge, card e table.
 */

/** @var array $obras */
/** @var string $busca */

$filtrando = $busca !== '';
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-base-content/70">
        <?= count($obras) ?> obra(s) <?= $filtrando ? 'encontrada(s)' : 'cadastrada(s)' ?>
    </p>

    <div class="flex flex-wrap items-center gap-2">
        <!-- Filtro: formulário GET, a busca vai na URL (?pagina=obras&busca=...) -->
        <form method="get" action="index.php" role="search" class="flex items-center gap-2">
            <!-- O GET troca toda a URL pelos campos do formulário; sem este campo, perderia o pagina=obras. -->
            <input type="hidden" name="pagina" value="obras">

            <!-- input do daisyUI: o <label> é a "caixa" do campo, com o ícone, o texto e o × dentro dela. -->
            <label class="input w-56">
                <i data-lucide="search" class="size-4 shrink-0 opacity-50"></i>
                <!-- O modelo procura no cliente, no engenheiro, na cidade e no número da UC -->
                <input
                    type="text"
                    name="busca"
                    value="<?= htmlspecialchars($busca) ?>"
                    placeholder="Cliente, cidade ou UC"
                    aria-label="Buscar obra por cliente, engenheiro, cidade ou número da UC"
                    title="Busca pelo cliente, engenheiro, cidade ou número da UC"
                >
                <?php if ($filtrando): ?>
                    <a
                        href="index.php?pagina=obras"
                        title="Limpar filtro"
                        aria-label="Limpar filtro"
                        class="btn btn-ghost btn-square btn-xs"
                    >
                        <i data-lucide="x" class="size-4"></i>
                    </a>
                <?php endif; ?>
            </label>

            <button
                type="submit"
                class="btn border-base-300 bg-base-100 hover:bg-base-200"
            >
                <i data-lucide="filter" class="size-4"></i>
                Filtrar
            </button>
        </form>

        <a
            href="index.php?pagina=obras&acao=criar"
            class="btn btn-primary"
        >
            <i data-lucide="plus" class="size-4"></i>
            Nova obra
        </a>
    </div>
</div>

<?php if (empty($obras)): ?>

    <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-8 text-center text-base-content/60">
        <?php if ($filtrando): ?>
            Nenhuma obra encontrada para "<?= htmlspecialchars($busca) ?>".
        <?php else: ?>
            Nenhuma obra cadastrada.
        <?php endif; ?>
    </div>

<?php else: ?>

    <!-- overflow-x-auto: no celular, se não couber, a tabela rola para o lado -->
    <div class="overflow-x-auto">
        <div class="card w-full bg-base-100 card-xs shadow-sm">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Cliente</th>
                            <th>Engenheiro</th>
                            <th>Local</th>
                            <th>Contrato</th>
                            <th class="text-right">Potência</th>
                            <th>Situação</th>
                            <th class="w-px whitespace-nowrap">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($obras as $obra): ?>
                            <tr>
                                <td><?= (int) $obra['id'] ?></td>
                                <!-- whitespace-nowrap: o nome do cliente numa linha só. As colunas de engenheiro
                                     e local podem quebrar a linha, mas só quando falta espaço na tela. -->
                                <td class="whitespace-nowrap">
                                    <!-- UC10, passo 1: clicar na obra abre os detalhes.
                                         link-hover: sublinhado só ao passar o mouse. -->
                                    <a
                                        href="index.php?pagina=obras&acao=detalhes&id=<?= (int) $obra['id'] ?>"
                                        title="Ver os detalhes da obra nº <?= (int) $obra['id'] ?>"
                                        class="link link-hover font-medium"
                                    >
                                        <?= htmlspecialchars($obra['cliente']) ?>
                                    </a>
                                    <!-- Número da unidade consumidora, embaixo do cliente, menor e mais claro -->
                                    <div class="text-xs text-base-content/60 tabular-nums">
                                        UC <?= htmlspecialchars($obra['numeroUc']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div><?= htmlspecialchars($obra['engenheiro']) ?></div>
                                    <div class="text-xs whitespace-nowrap text-base-content/60">
                                        CREA <?= htmlspecialchars($obra['crea']) ?>
                                    </div>
                                </td>
                                <!-- Local da instalação: a cidade e, embaixo, a concessionária que atende a UC -->
                                <td>
                                    <div><?= htmlspecialchars($obra['cidade']) ?>/<?= htmlspecialchars($obra['uf']) ?></div>
                                    <!-- whitespace-nowrap: a sigla não quebra no hífen ("NEOENERGIA-DF") -->
                                    <div class="text-xs whitespace-nowrap text-base-content/60"><?= htmlspecialchars($obra['concessionaria']) ?></div>
                                </td>
                                <!-- Formato::data e Formato::valor (aplicacao/Nucleo/Formato.php):
                                     "2026-06-01" → "01/06/2026" e "34500.00" → "34.500,00" -->
                                <td class="whitespace-nowrap tabular-nums">
                                    <div><?= Formato::data($obra['dataContrato']) ?></div>
                                    <div class="text-xs text-base-content/60">R$ <?= Formato::valor($obra['valorContrato']) ?></div>
                                </td>
                                <!-- RN08: a potência é calculada pelo modelo a partir dos módulos da obra -->
                                <td class="text-right whitespace-nowrap tabular-nums">
                                    <?php if ((float) $obra['potenciaKwp'] > 0): ?>
                                        <?= Formato::valor($obra['potenciaKwp']) ?> kWp
                                    <?php else: ?>
                                        <!-- Obra ainda sem módulos registrados (UC09) -->
                                        <span class="text-base-content/40" title="Nenhum módulo registrado na obra">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap">
                                    <?php if ($obra['dataConclusao'] !== null): ?>
                                        <!-- badge-success: verde -->
                                        <span
                                            class="badge badge-soft badge-success badge-sm"
                                            title="Concluída em <?= Formato::data($obra['dataConclusao']) ?>"
                                        >
                                            <i data-lucide="circle-check" class="size-3"></i>
                                            Concluída
                                        </span>
                                    <?php elseif ($obra['atrasada']): ?>
                                        <!-- RN11: não concluída e a data prevista já passou. badge-error: vermelho -->
                                        <span
                                            class="badge badge-soft badge-error badge-sm"
                                            title="Prevista para <?= Formato::data($obra['dataPrevista']) ?>"
                                        >
                                            <i data-lucide="clock-alert" class="size-3"></i>
                                            Atrasada <?= (int) $obra['diasAtraso'] ?> dia(s)
                                        </span>
                                    <?php else: ?>
                                        <!-- badge-info: azul -->
                                        <span
                                            class="badge badge-soft badge-info badge-sm"
                                            title="Prevista para <?= Formato::data($obra['dataPrevista']) ?>"
                                        >
                                            <i data-lucide="hammer" class="size-3"></i>
                                            Em andamento
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="flex gap-2">
                                        <a
                                            href="index.php?pagina=obras&acao=editar&id=<?= (int) $obra['id'] ?>"
                                            title="Editar"
                                            aria-label="Editar obra nº <?= (int) $obra['id'] ?>"
                                            class="btn btn-square btn-sm btn-ghost border-base-300 hover:border-primary hover:bg-primary/20"
                                        >
                                            <i data-lucide="pencil" class="size-4"></i>
                                        </a>

                                        <!-- Excluir altera dados: é um formulário POST, não um link.
                                             A confirmação avisa que os equipamentos da obra vão junto (RN03). -->
                                        <form
                                            method="post"
                                            action="index.php?pagina=obras&acao=excluir&id=<?= (int) $obra['id'] ?>"
                                            data-confirmar="Excluir a obra nº <?= (int) $obra['id'] ?> (<?= htmlspecialchars($obra['cliente']) ?>)? Os equipamentos registrados nela também serão excluídos."
                                            onsubmit="return confirm(this.dataset.confirmar)"
                                        >
                                            <button
                                                type="submit"
                                                title="Excluir"
                                                aria-label="Excluir obra nº <?= (int) $obra['id'] ?>"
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
