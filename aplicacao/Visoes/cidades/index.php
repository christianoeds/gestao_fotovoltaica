<?php
/**
 * Visão da listagem de cidades.
 *
 * Variáveis recebidas do CidadeControlador::index():
 *   $cidades  lista de cidades; cada uma com 'id', 'nome' e 'uf'
 *   $busca    texto do filtro pelo nome ('' quando não há filtro)
 *
 * Componentes do daisyUI usados: input (campo de busca), btn (botões) e table.
 */

/** @var array $cidades */
/** @var string $busca */

$filtrando = $busca !== '';
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-base-content/70">
        <?= count($cidades) ?> cidade(s) <?= $filtrando ? 'encontrada(s)' : 'cadastrada(s)' ?>
    </p>

    <div class="flex flex-wrap items-center gap-2">
        <!-- Filtro: formulário GET, a busca vai na URL (?pagina=cidades&busca=...) -->
        <form method="get" action="index.php" role="search" class="flex items-center gap-2">
            <!-- O GET troca toda a URL pelos campos do formulário; sem este campo, perderia o pagina=cidades. -->
            <input type="hidden" name="pagina" value="cidades">

            <!-- input do daisyUI: o <label> é a "caixa" do campo, com o ícone, o texto e o × dentro dela.
                 Clicar em qualquer parte da caixa coloca o cursor no campo. -->
            <label class="input w-52">
                <!-- shrink-0: o campo ocupa 100% da caixa e, sem isto, espreme o ícone -->
                <i data-lucide="search" class="size-4 shrink-0 opacity-50"></i>
                <input
                    type="text"
                    name="busca"
                    value="<?= htmlspecialchars($busca) ?>"
                    placeholder="Buscar pelo nome"
                    aria-label="Buscar cidade pelo nome"
                >
                <?php if ($filtrando): ?>
                    <a
                        href="index.php?pagina=cidades"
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
            href="index.php?pagina=cidades&acao=criar"
            class="btn btn-primary"
        >
            <i data-lucide="plus" class="size-4"></i>
            Nova cidade
        </a>
    </div>
</div>

<?php if (empty($cidades)): ?>

    <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-8 text-center text-base-content/60">
        <?php if ($filtrando): ?>
            Nenhuma cidade encontrada para "<?= htmlspecialchars($busca) ?>".
        <?php else: ?>
            Nenhuma cidade cadastrada.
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
                            <th>Nome</th>
                            <th>UF</th>
                            <th class="w-px whitespace-nowrap">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cidades as $cidade): ?>
                            <tr>
                                <td><?= (int) $cidade['id'] ?></td>
                                <td><?= htmlspecialchars($cidade['nome']) ?></td>
                                <td><?= htmlspecialchars($cidade['uf']) ?></td>
                                <td class="whitespace-nowrap">
                                    <div class="flex gap-2">
                                        <!-- btn-square btn-sm: botão quadrado pequeno, só com o ícone.
                                             btn-ghost tira o fundo; a borda e o hover âmbar vêm das classes do Tailwind. -->
                                        <a
                                            href="index.php?pagina=cidades&acao=editar&id=<?= (int) $cidade['id'] ?>"
                                            title="Editar"
                                            aria-label="Editar <?= htmlspecialchars($cidade['nome']) ?>"
                                            class="btn btn-square btn-sm btn-ghost border-base-300 hover:border-primary hover:bg-primary/20"
                                        >
                                            <i data-lucide="pencil" class="size-4"></i>
                                        </a>

                                        <!-- Excluir altera dados: é um formulário POST, não um link.
                                             Antes de enviar, o navegador pede confirmação com o texto do data-confirmar. -->
                                        <form
                                            method="post"
                                            action="index.php?pagina=cidades&acao=excluir&id=<?= (int) $cidade['id'] ?>"
                                            data-confirmar="Excluir a cidade <?= htmlspecialchars($cidade['nome'] . '/' . $cidade['uf']) ?>?"
                                            onsubmit="return confirm(this.dataset.confirmar)"
                                        >
                                            <!-- Mesmo botão do editar, com o hover vermelho (cor "error" do tema) -->
                                            <button
                                                type="submit"
                                                title="Excluir"
                                                aria-label="Excluir <?= htmlspecialchars($cidade['nome']) ?>"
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
