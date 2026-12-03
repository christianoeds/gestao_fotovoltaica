<?php
/**
 * Visão da listagem de clientes.
 *
 * Variáveis recebidas do ClienteControlador::index():
 *   $clientes  lista de clientes; cada um com 'id', 'pessoa_id', 'cpfCnpj', 'nome',
 *              'telefone', 'email', 'logradouro', 'numero', 'bairro', 'cidade_id',
 *              'cidade', 'uf' e 'ehEngenheiro' (1 ou 0)
 *   $busca     texto do filtro pelo nome ou pelo CPF/CNPJ ('' quando não há filtro)
 *
 * Componentes do daisyUI usados: input (campo de busca), btn (botões), badge, card e table.
 */

/** @var array $clientes */
/** @var string $busca */

$filtrando = $busca !== '';

// O banco guarda CPF/CNPJ e telefone só com números; na tabela eles aparecem pontuados.
// preg_replace com grupos: cada (\d{3}) guarda um pedaço, e $1, $2... os devolvem
// na ordem, com a pontuação entre eles. (As mesmas regras do formulário de edição.)
$formatarDocumento = function (string $numeros): string {
    if (strlen($numeros) === 11) {
        return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $numeros);
    }

    return preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $numeros);
};

$formatarTelefone = function (string $numeros): string {
    // (\d{4,5}): 4 dígitos no fixo, 5 no celular.
    return preg_replace('/^(\d{2})(\d{4,5})(\d{4})$/', '($1) $2-$3', $numeros);
};
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-base-content/70">
        <?= count($clientes) ?> cliente(s) <?= $filtrando ? 'encontrado(s)' : 'cadastrado(s)' ?>
    </p>

    <div class="flex flex-wrap items-center gap-2">
        <!-- Filtro: formulário GET, a busca vai na URL (?pagina=clientes&busca=...) -->
        <form method="get" action="index.php" role="search" class="flex items-center gap-2">
            <!-- O GET troca toda a URL pelos campos do formulário; sem este campo, perderia o pagina=clientes. -->
            <input type="hidden" name="pagina" value="clientes">

            <!-- input do daisyUI: o <label> é a "caixa" do campo, com o ícone, o texto e o × dentro dela. -->
            <label class="input w-56">
                <!-- shrink-0: o campo ocupa 100% da caixa e, sem isto, espreme o ícone -->
                <i data-lucide="search" class="size-4 shrink-0 opacity-50"></i>
                <!-- O modelo procura no nome e no CPF/CNPJ (com ou sem pontuação) -->
                <input
                    type="text"
                    name="busca"
                    value="<?= htmlspecialchars($busca) ?>"
                    placeholder="Nome ou CPF/CNPJ"
                    aria-label="Buscar cliente por nome ou CPF/CNPJ"
                >
                <?php if ($filtrando): ?>
                    <a
                        href="index.php?pagina=clientes"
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
            href="index.php?pagina=clientes&acao=criar"
            class="btn btn-primary"
        >
            <i data-lucide="plus" class="size-4"></i>
            Novo cliente
        </a>
    </div>
</div>

<?php if (empty($clientes)): ?>

    <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-8 text-center text-base-content/60">
        <?php if ($filtrando): ?>
            Nenhum cliente encontrado para "<?= htmlspecialchars($busca) ?>".
        <?php else: ?>
            Nenhum cliente cadastrado.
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
                            <th>CPF/CNPJ</th>
                            <th>Telefone</th>
                            <th>Cidade</th>
                            <th class="w-px whitespace-nowrap">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clientes as $cliente): ?>
                            <tr>
                                <td><?= (int) $cliente['id'] ?></td>
                                <td>
                                    <!-- Sem flex-wrap: o selo fica sempre ao lado do nome -->
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium"><?= htmlspecialchars($cliente['nome']) ?></span>
                                        <?php if ($cliente['ehEngenheiro']): ?>
                                            <!-- RN12: a mesma pessoa também é engenheiro.
                                                 badge-primary badge-soft: etiqueta âmbar clarinha. -->
                                            <span class="badge badge-soft badge-primary badge-sm whitespace-nowrap">
                                                <i data-lucide="user-cog" class="size-3"></i>
                                                Engenheiro
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <!-- O e-mail fica embaixo do nome, menor e mais claro (é opcional) -->
                                    <?php if ($cliente['email'] !== null): ?>
                                        <div class="text-xs text-base-content/60"><?= htmlspecialchars($cliente['email']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <!-- tabular-nums: algarismos com a mesma largura, para os documentos alinharem -->
                                <td class="whitespace-nowrap tabular-nums">
                                    <!-- RN01: o tipo de cliente é deduzido pelo tamanho do documento.
                                         w-8 justify-center: as duas etiquetas com a mesma largura. -->
                                    <span
                                        class="badge badge-ghost badge-sm w-8 justify-center"
                                        title="<?= strlen($cliente['cpfCnpj']) === 11 ? 'Pessoa física' : 'Pessoa jurídica' ?>"
                                    >
                                        <?= strlen($cliente['cpfCnpj']) === 11 ? 'PF' : 'PJ' ?>
                                    </span>
                                    <?= $formatarDocumento($cliente['cpfCnpj']) ?>
                                </td>
                                <td class="whitespace-nowrap tabular-nums"><?= $formatarTelefone($cliente['telefone']) ?></td>
                                <td class="whitespace-nowrap">
                                    <?= htmlspecialchars($cliente['cidade']) ?>/<?= htmlspecialchars($cliente['uf']) ?>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="flex gap-2">
                                        <a
                                            href="index.php?pagina=clientes&acao=editar&id=<?= (int) $cliente['id'] ?>"
                                            title="Editar"
                                            aria-label="Editar <?= htmlspecialchars($cliente['nome']) ?>"
                                            class="btn btn-square btn-sm btn-ghost border-base-300 hover:border-primary hover:bg-primary/20"
                                        >
                                            <i data-lucide="pencil" class="size-4"></i>
                                        </a>

                                        <!-- Excluir altera dados: é um formulário POST, não um link.
                                             Se a pessoa também for engenheiro, a confirmação avisa que
                                             ela continua no cadastro de engenheiros (RN12). -->
                                        <form
                                            method="post"
                                            action="index.php?pagina=clientes&acao=excluir&id=<?= (int) $cliente['id'] ?>"
                                            data-confirmar="Excluir o cliente <?= htmlspecialchars($cliente['nome']) ?>?<?= $cliente['ehEngenheiro'] ? ' Os dados continuam no cadastro de engenheiros.' : '' ?>"
                                            onsubmit="return confirm(this.dataset.confirmar)"
                                        >
                                            <button
                                                type="submit"
                                                title="Excluir"
                                                aria-label="Excluir <?= htmlspecialchars($cliente['nome']) ?>"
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
