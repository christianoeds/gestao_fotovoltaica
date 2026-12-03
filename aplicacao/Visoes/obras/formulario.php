<?php
/**
 * Visão do formulário de obra (cadastrar e editar os dados do contrato).
 *
 * Variáveis recebidas do ObraControlador (pelo renderizarFormulario()):
 *   $obra             valores dos campos: 'cliente_id', 'engenheiro_id', 'concessionaria_id',
 *                     'cidade_id', 'numeroUc', 'logradouro', 'numero', 'bairro', 'tipoLigacao',
 *                     'dataContrato', 'valorContrato' (já com vírgula, ex.: "34.500,00") e
 *                     'dataPrevista' (vazio ao cadastrar; ao editar, também terá o 'id')
 *   $clientes         lista para o <select> de cliente (Cliente::listar())
 *   $engenheiros      lista para o <select> de engenheiro (Engenheiro::listar())
 *   $concessionarias  lista para o <select> de concessionária (Concessionaria::listar())
 *   $cidades          lista para o <select> de cidade (Cidade::listar())
 *   $erro             mensagem de erro para mostrar acima do formulário, ou null
 *
 * As datas do andamento (protocolo, aprovação e conclusão) não estão aqui:
 * têm formulário próprio (UC08).
 *
 * Componentes do daisyUI usados: alert, card, fieldset, input, select, divider e btn.
 */

/** @var array $obra */
/** @var array $clientes */
/** @var array $engenheiros */
/** @var array $concessionarias */
/** @var array $cidades */
/** @var string|null $erro */

// Sem id: é uma obra nova (ação "salvar").
// Com id: é uma obra existente (ação "atualizar").
$editando = !empty($obra['id']);
$destino  = $editando
    ? 'index.php?pagina=obras&acao=atualizar&id=' . (int) $obra['id']
    : 'index.php?pagina=obras&acao=salvar';

// Valores atuais dos cinco <select>, como texto.
// Ao editar, o banco manda os ids como número (6); quando o formulário volta
// com erro, eles vêm do POST como texto ("6"). Com (string), os dois casos
// podem ser comparados com === no "selected".
$clienteAtual        = (string) ($obra['cliente_id'] ?? '');
$engenheiroAtual     = (string) ($obra['engenheiro_id'] ?? '');
$concessionariaAtual = (string) ($obra['concessionaria_id'] ?? '');
$cidadeAtual         = (string) ($obra['cidade_id'] ?? '');
$tipoLigacaoAtual    = (string) ($obra['tipoLigacao'] ?? '');

// Cidades agrupadas por UF, para os <optgroup> (igual ao formulário de clientes).
$cidadesPorUf = [];

foreach ($cidades as $cidade) {
    $cidadesPorUf[$cidade['uf']][] = $cidade;
}

// UC02, pré-condição: precisa existir ao menos um cliente, um engenheiro, uma
// concessionária e uma cidade. Esta lista guarda os cadastros que estão vazios,
// para o aviso no topo: página da URL => texto do aviso.
$faltando = [];

if (empty($clientes)) {
    $faltando['clientes'] = 'clientes';
}

if (empty($engenheiros)) {
    $faltando['engenheiros'] = 'engenheiros';
}

if (empty($concessionarias)) {
    $faltando['concessionarias'] = 'concessionárias';
}

if (empty($cidades)) {
    $faltando['cidades'] = 'cidades';
}
?>
<div class="max-w-3xl">

    <?php if (!empty($erro)): ?>
        <div
            role="alert"
            class="alert alert-soft alert-error mb-4"
        >
            <i data-lucide="circle-alert" class="size-4 shrink-0"></i>
            <span><?= htmlspecialchars($erro) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($faltando)): ?>
        <!-- Com algum cadastro vazio, um dos <select> ficaria sem opções e não daria para salvar. -->
        <div
            role="alert"
            class="alert alert-soft alert-warning mb-4"
        >
            <i data-lucide="triangle-alert" class="size-4 shrink-0"></i>
            <span>
                Para cadastrar uma obra, cadastre antes:
                <?php foreach ($faltando as $pagina => $texto): ?>
                    <a href="index.php?pagina=<?= $pagina ?>&acao=criar" class="link font-semibold"><?= $texto ?></a>
                <?php endforeach; ?>
            </span>
        </div>
    <?php endif; ?>

    <form
        method="post"
        action="<?= $destino ?>"
        class="card bg-base-100 shadow-sm"
    >
        <div class="card-body gap-4">

            <!-- ===== Cliente e engenheiro ===== -->

            <!-- divider-start: linha com o título da seção no começo -->
            <div class="divider divider-start my-0 text-sm font-semibold text-base-content/70">
                Contratante e responsável
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <fieldset class="fieldset">
                    <label
                        for="cliente_id"
                        class="fieldset-legend"
                    >
                        Cliente
                    </label>
                    <!-- O documento ao lado do nome ajuda a separar clientes com nomes parecidos -->
                    <select
                        id="cliente_id"
                        name="cliente_id"
                        required
                        autofocus
                        class="select w-full"
                    >
                        <option value="">Selecione</option>
                        <?php foreach ($clientes as $cliente): ?>
                            <option
                                value="<?= (int) $cliente['id'] ?>"
                                <?= (string) $cliente['id'] === $clienteAtual ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($cliente['nome']) ?> (<?= Formato::cpfCnpj($cliente['cpfCnpj']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="engenheiro_id"
                        class="fieldset-legend"
                    >
                        Engenheiro responsável
                    </label>
                    <select
                        id="engenheiro_id"
                        name="engenheiro_id"
                        required
                        class="select w-full"
                    >
                        <option value="">Selecione</option>
                        <?php foreach ($engenheiros as $engenheiro): ?>
                            <option
                                value="<?= (int) $engenheiro['id'] ?>"
                                <?= (string) $engenheiro['id'] === $engenheiroAtual ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($engenheiro['nome']) ?> (CREA <?= htmlspecialchars($engenheiro['crea']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </fieldset>
            </div>

            <!-- ===== Unidade consumidora ===== -->

            <div class="divider divider-start my-0 text-sm font-semibold text-base-content/70">
                Unidade consumidora
            </div>

            <!-- Concessionária mais larga (2 de 4 colunas); UC e tipo de ligação com 1 cada -->
            <div class="grid gap-4 sm:grid-cols-4">
                <fieldset class="fieldset sm:col-span-2">
                    <label
                        for="concessionaria_id"
                        class="fieldset-legend"
                    >
                        Concessionária
                    </label>
                    <select
                        id="concessionaria_id"
                        name="concessionaria_id"
                        required
                        class="select w-full"
                    >
                        <option value="">Selecione</option>
                        <?php foreach ($concessionarias as $concessionaria): ?>
                            <option
                                value="<?= (int) $concessionaria['id'] ?>"
                                <?= (string) $concessionaria['id'] === $concessionariaAtual ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($concessionaria['nome']) ?> (<?= htmlspecialchars($concessionaria['sigla']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="numeroUc"
                        class="fieldset-legend"
                    >
                        Número da UC
                    </label>
                    <!-- type="text": o número da UC é um código, não uma quantidade
                         (pode ter zeros à esquerda). maxlength 20: VARCHAR(20). -->
                    <input
                        type="text"
                        id="numeroUc"
                        name="numeroUc"
                        required
                        maxlength="20"
                        inputmode="numeric"
                        autocomplete="off"
                        placeholder="Ex.: 3004561201"
                        value="<?= htmlspecialchars((string) ($obra['numeroUc'] ?? '')) ?>"
                        class="input w-full tabular-nums"
                    >
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="tipoLigacao"
                        class="fieldset-legend"
                    >
                        Tipo de ligação
                    </label>
                    <!-- TIPOS_LIGACAO (RN04): a chave ('bifasica') vai no value e é o que o
                         banco grava; o valor ('Bifásica') é o texto que o usuário vê. -->
                    <select
                        id="tipoLigacao"
                        name="tipoLigacao"
                        required
                        class="select w-full"
                    >
                        <option value="">Selecione</option>
                        <?php foreach (Obra::TIPOS_LIGACAO as $valorTipo => $textoTipo): ?>
                            <option
                                value="<?= $valorTipo ?>"
                                <?= $valorTipo === $tipoLigacaoAtual ? 'selected' : '' ?>
                            >
                                <?= $textoTipo ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </fieldset>
            </div>

            <!-- ===== Local da instalação ===== -->

            <div class="divider divider-start my-0 text-sm font-semibold text-base-content/70">
                Local da instalação
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                <fieldset class="fieldset sm:col-span-3">
                    <label
                        for="logradouro"
                        class="fieldset-legend"
                    >
                        Logradouro
                    </label>
                    <input
                        type="text"
                        id="logradouro"
                        name="logradouro"
                        required
                        maxlength="100"
                        placeholder="Rua, avenida, rodovia..."
                        value="<?= htmlspecialchars($obra['logradouro'] ?? '') ?>"
                        class="input w-full"
                    >
                    <!-- Dicionário de dados: o local da obra pode ser diferente do endereço do cliente -->
                    <p class="label whitespace-normal">Onde a usina será instalada (pode ser diferente do endereço do cliente).</p>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="numero"
                        class="fieldset-legend"
                    >
                        Número
                    </label>
                    <!-- type="text": aceita "S/N", "120-A" e "Km 12" (VARCHAR(10)) -->
                    <input
                        type="text"
                        id="numero"
                        name="numero"
                        required
                        maxlength="10"
                        placeholder="Ex.: 120 ou S/N"
                        value="<?= htmlspecialchars($obra['numero'] ?? '') ?>"
                        class="input w-full"
                    >
                </fieldset>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <fieldset class="fieldset">
                    <label
                        for="bairro"
                        class="fieldset-legend"
                    >
                        Bairro ou região
                    </label>
                    <input
                        type="text"
                        id="bairro"
                        name="bairro"
                        required
                        maxlength="60"
                        placeholder="Ex.: Centro ou Zona Rural"
                        value="<?= htmlspecialchars($obra['bairro'] ?? '') ?>"
                        class="input w-full"
                    >
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="cidade_id"
                        class="fieldset-legend"
                    >
                        Cidade
                    </label>
                    <!-- <optgroup>: as cidades agrupadas pela UF -->
                    <select
                        id="cidade_id"
                        name="cidade_id"
                        required
                        class="select w-full"
                    >
                        <option value="">Selecione</option>
                        <?php foreach ($cidadesPorUf as $uf => $cidadesDaUf): ?>
                            <optgroup label="<?= htmlspecialchars($uf) ?>">
                                <?php foreach ($cidadesDaUf as $cidade): ?>
                                    <option
                                        value="<?= (int) $cidade['id'] ?>"
                                        <?= (string) $cidade['id'] === $cidadeAtual ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($cidade['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </fieldset>
            </div>

            <!-- ===== Contrato ===== -->

            <div class="divider divider-start my-0 text-sm font-semibold text-base-content/70">
                Contrato
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <fieldset class="fieldset">
                    <label
                        for="dataContrato"
                        class="fieldset-legend"
                    >
                        Data do contrato
                    </label>
                    <!-- type="date": o navegador mostra um calendário e exibe a data como
                         DD/MM/AAAA, mas envia (e recebe no value) no formato do banco, AAAA-MM-DD. -->
                    <input
                        type="date"
                        id="dataContrato"
                        name="dataContrato"
                        required
                        value="<?= htmlspecialchars($obra['dataContrato'] ?? '') ?>"
                        class="input w-full"
                    >
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="valorContrato"
                        class="fieldset-legend"
                    >
                        Valor do contrato
                    </label>
                    <!-- Como o preço dos equipamentos: type="text" para aceitar "34.500,00",
                         e o controlador converte com Formato::lerValor. -->
                    <label class="input w-full">
                        <span class="label">R$</span>
                        <input
                            type="text"
                            id="valorContrato"
                            name="valorContrato"
                            required
                            inputmode="decimal"
                            placeholder="34.500,00"
                            value="<?= htmlspecialchars($obra['valorContrato'] ?? '') ?>"
                            class="tabular-nums"
                        >
                    </label>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="dataPrevista"
                        class="fieldset-legend"
                    >
                        Conclusão prevista
                    </label>
                    <input
                        type="date"
                        id="dataPrevista"
                        name="dataPrevista"
                        required
                        value="<?= htmlspecialchars($obra['dataPrevista'] ?? '') ?>"
                        class="input w-full"
                    >
                    <!-- RN06 e RN11 -->
                    <p class="label whitespace-normal">Não pode ser antes do contrato. Depois dela, a obra não concluída fica atrasada.</p>
                </fieldset>
            </div>

            <?php if ($editando): ?>
                <!-- O andamento tem tela própria (UC08): este formulário não mexe nele. -->
                <div class="alert alert-soft alert-info">
                    <i data-lucide="info" class="size-4 shrink-0"></i>
                    <span>As datas de protocolo, aprovação e conclusão são registradas no andamento da obra.</span>
                </div>
            <?php endif; ?>

            <div class="card-actions mt-2 items-center border-t border-base-300 pt-5">
                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i data-lucide="save" class="size-4"></i>
                    Salvar
                </button>
                <a
                    href="index.php?pagina=obras"
                    class="btn btn-ghost"
                >
                    Cancelar
                </a>
            </div>
        </div>
    </form>
</div>
