<?php
/**
 * Visão da listagem de fabricantes.
 *
 * Variáveis recebidas do FabricanteControlador::index():
 *   $fabricantes  lista de fabricantes; cada um com 'id', 'nome' e 'paisOrigem'
 *   $busca        texto do filtro pelo nome ('' quando não há filtro)
 */

/** @var array $fabricantes */
/** @var string $busca */

$filtrando = $busca !== '';
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-base-content/70">
        <?= count($fabricantes) ?> fabricante(s) <?= $filtrando ? 'encontrado(s)' : 'cadastrado(s)' ?>
    </p>

    <div class="flex flex-wrap items-center gap-2">
        <!-- Filtro: formulário GET, a busca vai na URL (?pagina=fabricantes&busca=...) -->
        <form method="get" action="index.php" role="search" class="flex items-center gap-2">
            <!-- O GET troca toda a URL pelos campos do formulário; sem este campo, perderia o pagina=fabricantes. -->
            <input type="hidden" name="pagina" value="fabricantes">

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
                    aria-label="Buscar fabricante pelo nome"
                >
                <?php if ($filtrando): ?>
                    <a
                        href="index.php?pagina=fabricantes"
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
            href="index.php?pagina=fabricantes&acao=criar"
            class="btn btn-primary"
        >
            <i data-lucide="plus" class="size-4"></i>
            Novo fabricante
        </a>
    </div>
</div>

<?php if (empty($fabricantes)): ?>

    <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-8 text-center text-base-content/60">
        <?php if ($filtrando): ?>
            Nenhum fabricante encontrado para "<?= htmlspecialchars($busca) ?>".
        <?php else: ?>
            Nenhum fabricante cadastrado.
        <?php endif; ?>
    </div>

<?php else: ?>

    <div class="overflow-x-auto">
        <div class="card w-full bg-base-100 card-xs shadow-sm">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nome</th>
                            <th>País de origem</th>
                            <th class="w-px whitespace-nowrap">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fabricantes as $fabricante): ?>
                            <tr>
                                <td><?= (int) $fabricante['id'] ?></td>
                                <td><?= htmlspecialchars($fabricante['nome']) ?></td>
                                <td><?= htmlspecialchars($fabricante['paisOrigem']) ?></td>
                                <td class="whitespace-nowrap">
                                    <div class="flex gap-2">
                                        <!-- btn-square btn-sm: botão quadrado pequeno, só com o ícone.
                                             btn-ghost tira o fundo; a borda e o hover âmbar vêm das classes do Tailwind. -->
                                        <a
                                            href="index.php?pagina=fabricantes&acao=editar&id=<?= (int) $fabricante['id'] ?>"
                                            title="Editar"
                                            aria-label="Editar <?= htmlspecialchars($fabricante['nome']) ?>"
                                            class="btn btn-square btn-sm btn-ghost border-base-300 hover:border-primary hover:bg-primary/20"
                                        >
                                            <i data-lucide="pencil" class="size-4"></i>
                                        </a>

                                        <!-- Excluir altera dados: é um formulário POST, não um link.
                                             Antes de enviar, o navegador pede confirmação com o texto do data-confirmar. -->
                                        <form
                                            method="post"
                                            action="index.php?pagina=fabricantes&acao=excluir&id=<?= (int) $fabricante['id'] ?>"
                                            data-confirmar="Excluir o fabricante <?= htmlspecialchars($fabricante['nome'] . '/' . $fabricante['paisOrigem']) ?>?"
                                            onsubmit="return confirm(this.dataset.confirmar)"
                                        >
                                            <!-- Mesmo botão do editar, com o hover vermelho (cor "error" do tema) -->
                                            <button
                                                type="submit"
                                                title="Excluir"
                                                aria-label="Excluir <?= htmlspecialchars($fabricante['nome']) ?>"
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
