<?php
/**
 * Visão da listagem de engenheiros.
 *
 * Variáveis recebidas do EngenheiroControlador::index():
 *   $engenheiros  lista de engenheiros; cada um com 'id', 'pessoa_id', 'crea', 'nome',
 *                 'telefone', 'email', 'logradouro', 'numero', 'bairro', 'cidade_id',
 *                 'cidade', 'uf' e 'ehCliente' (1 ou 0)
 *   $busca        texto do filtro pelo nome ou pelo CREA ('' quando não há filtro)
 *
 * É a mesma tela da listagem de clientes, trocando o CPF/CNPJ pelo CREA
 * e o selo "Engenheiro" pelo selo "Cliente".
 *
 * Componentes do daisyUI usados: input (campo de busca), btn (botões), badge, card e table.
 */

/** @var array $engenheiros */
/** @var string $busca */

$filtrando = $busca !== '';
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-base-content/70">
        <?= count($engenheiros) ?> engenheiro(s) <?= $filtrando ? 'encontrado(s)' : 'cadastrado(s)' ?>
    </p>

    <div class="flex flex-wrap items-center gap-2">
        <!-- Filtro: formulário GET, a busca vai na URL (?pagina=engenheiros&busca=...) -->
        <form method="get" action="index.php" role="search" class="flex items-center gap-2">
            <!-- O GET troca toda a URL pelos campos do formulário; sem este campo, perderia o pagina=engenheiros. -->
            <input type="hidden" name="pagina" value="engenheiros">

            <!-- input do daisyUI: o <label> é a "caixa" do campo, com o ícone, o texto e o × dentro dela. -->
            <label class="input w-56">
                <!-- shrink-0: o campo ocupa 100% da caixa e, sem isto, espreme o ícone -->
                <i data-lucide="search" class="size-4 shrink-0 opacity-50"></i>
                <!-- O modelo procura no nome e no CREA ("D-GO" encontra os registrados em Goiás) -->
                <input
                    type="text"
                    name="busca"
                    value="<?= htmlspecialchars($busca) ?>"
                    placeholder="Nome ou CREA"
                    aria-label="Buscar engenheiro por nome ou CREA"
                >
                <?php if ($filtrando): ?>
                    <a
                        href="index.php?pagina=engenheiros"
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
            href="index.php?pagina=engenheiros&acao=criar"
            class="btn btn-primary"
        >
            <i data-lucide="plus" class="size-4"></i>
            Novo engenheiro
        </a>
    </div>
</div>

<?php if (empty($engenheiros)): ?>

    <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-8 text-center text-base-content/60">
        <?php if ($filtrando): ?>
            Nenhum engenheiro encontrado para "<?= htmlspecialchars($busca) ?>".
        <?php else: ?>
            Nenhum engenheiro cadastrado.
        <?php endif; ?>
    </div>

<?php else: ?>

    <!-- overflow-x-auto: no celular, se não couber, a tabela rola para o lado -->
    <div class="overflow-x-auto">
        <!-- card do daisyUI: caixa branca com cantos arredondados e sombra.
             card-xs: versão compacta (menos espaço interno no card-body). -->
        <div class="card w-full bg-base-100 card-xs shadow-sm">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nome</th>
                            <th>CREA</th>
                            <th>Telefone</th>
                            <th>Cidade</th>
                            <th class="w-px whitespace-nowrap">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($engenheiros as $engenheiro): ?>
                            <tr>
                                <td><?= (int) $engenheiro['id'] ?></td>
                                <td>
                                    <!-- Sem flex-wrap: o selo fica sempre ao lado do nome -->
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium"><?= htmlspecialchars($engenheiro['nome']) ?></span>
                                        <?php if ($engenheiro['ehCliente']): ?>
                                            <!-- RN12: a mesma pessoa também é cliente.
                                                 badge-primary badge-soft: etiqueta âmbar clarinha
                                                 (a mesma do selo "Engenheiro" na listagem de clientes). -->
                                            <span class="badge badge-soft badge-primary badge-sm whitespace-nowrap">
                                                <i data-lucide="users" class="size-3"></i>
                                                Cliente
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <!-- O e-mail fica embaixo do nome, menor e mais claro (é opcional) -->
                                    <?php if ($engenheiro['email'] !== null): ?>
                                        <div class="text-xs text-base-content/60"><?= htmlspecialchars($engenheiro['email']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <!-- O CREA é guardado do jeito que é mostrado (em maiúsculas), sem formatação.
                                     tabular-nums: algarismos com a mesma largura, para os registros alinharem. -->
                                <td class="whitespace-nowrap tabular-nums"><?= htmlspecialchars($engenheiro['crea']) ?></td>
                                <!-- Formato::telefone: "37991234501" → "(37) 99123-4501" (aplicacao/Nucleo/Formato.php) -->
                                <td class="whitespace-nowrap tabular-nums"><?= Formato::telefone($engenheiro['telefone']) ?></td>
                                <td class="whitespace-nowrap">
                                    <?= htmlspecialchars($engenheiro['cidade']) ?>/<?= htmlspecialchars($engenheiro['uf']) ?>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="flex gap-2">
                                        <a
                                            href="index.php?pagina=engenheiros&acao=editar&id=<?= (int) $engenheiro['id'] ?>"
                                            title="Editar"
                                            aria-label="Editar <?= htmlspecialchars($engenheiro['nome']) ?>"
                                            class="btn btn-square btn-sm btn-ghost border-base-300 hover:border-primary hover:bg-primary/20"
                                        >
                                            <i data-lucide="pencil" class="size-4"></i>
                                        </a>

                                        <!-- Excluir altera dados: é um formulário POST, não um link.
                                             Se a pessoa também for cliente, a confirmação avisa que
                                             ela continua no cadastro de clientes (RN12). -->
                                        <form
                                            method="post"
                                            action="index.php?pagina=engenheiros&acao=excluir&id=<?= (int) $engenheiro['id'] ?>"
                                            data-confirmar="Excluir o engenheiro <?= htmlspecialchars($engenheiro['nome']) ?>?<?= $engenheiro['ehCliente'] ? ' Os dados continuam no cadastro de clientes.' : '' ?>"
                                            onsubmit="return confirm(this.dataset.confirmar)"
                                        >
                                            <button
                                                type="submit"
                                                title="Excluir"
                                                aria-label="Excluir <?= htmlspecialchars($engenheiro['nome']) ?>"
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
