<?php
/**
 * Visão dos detalhes da obra (UC10). Só consulta: não tem formulário.
 *
 * Variáveis recebidas do ObraControlador::detalhes():
 *   $obra            a obra (Obra::buscar()): colunas da tabela, nomes e valores calculados
 *                    ('potenciaKwp', 'diasHomologacao', 'atrasada' e 'diasAtraso')
 *   $cliente         o cliente da obra (Cliente::buscar()): 'nome', 'cpfCnpj', 'telefone', 'email', 'cidade', 'uf'...
 *   $engenheiro      o engenheiro responsável (Engenheiro::buscar()): 'nome', 'crea', 'telefone', 'email'...
 *   $concessionaria  a concessionária (Concessionaria::buscar()): 'nome', 'sigla' e 'uf'
 *
 * Cuidado com nomes: esta visão roda no mesmo escopo do layout, que usa $titulo,
 * $conteudo, $mensagem, $pagina, $paginaAtual, $icone, $rotulo, $itensMenu e $ehErro.
 * Por isso nenhuma variável daqui usa esses nomes.
 *
 * Componentes do daisyUI usados: badge, btn, alert, stats, card e steps.
 */

/** @var array $obra */
/** @var array $cliente */
/** @var array $engenheiro */
/** @var array $concessionaria */

$id        = (int) $obra['id'];
$concluida = $obra['dataConclusao'] !== null;

// As 4 etapas da obra, na ordem (as mesmas da tela de andamento).
$etapas = [
    'Contrato'  => $obra['dataContrato'],
    'Protocolo' => $obra['dataProtocolo'],
    'Aprovação' => $obra['dataAprovacao'],
    'Conclusão' => $obra['dataConclusao'],
];
?>
<div class="max-w-5xl space-y-4">

    <!-- ===== Topo: situação e atalhos ===== -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-sm text-base-content/70">
            <!-- Mesmo selo da lista de obras -->
            <?php if ($concluida): ?>
                <span class="badge badge-soft badge-success">
                    <i data-lucide="circle-check" class="size-3.5"></i>
                    Concluída
                </span>
            <?php elseif ($obra['atrasada']): ?>
                <span class="badge badge-soft badge-error">
                    <i data-lucide="clock-alert" class="size-3.5"></i>
                    Atrasada
                </span>
            <?php else: ?>
                <span class="badge badge-soft badge-info">
                    <i data-lucide="hammer" class="size-3.5"></i>
                    Em andamento
                </span>
            <?php endif; ?>
            <span>
                <?= htmlspecialchars($obra['cliente']) ?> · <?= htmlspecialchars($obra['cidade']) ?>/<?= htmlspecialchars($obra['uf']) ?>
            </span>
        </div>

        <!-- UC10, passo 3: os atalhos para o andamento (UC08) e os equipamentos (UC09) -->
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="index.php?pagina=obras&acao=andamento&id=<?= $id ?>"
                class="btn btn-primary"
            >
                <i data-lucide="list-checks" class="size-4"></i>
                Andamento
            </a>

            <!-- btn-disabled: aparência de desativado e não recebe clique.
                 Os equipamentos da obra (UC09) ainda não foram feitos. -->
            <span
                class="btn btn-disabled"
                aria-disabled="true"
                title="Os equipamentos da obra ainda não foram implementados"
            >
                <i data-lucide="zap" class="size-4"></i>
                Equipamentos
            </span>

            <a
                href="index.php?pagina=obras&acao=editar&id=<?= $id ?>"
                class="btn border-base-300 bg-base-100 hover:bg-base-200"
            >
                <i data-lucide="pencil" class="size-4"></i>
                Editar
            </a>
        </div>
    </div>

    <?php if ($obra['atrasada']): ?>
        <!-- RN11 -->
        <div
            role="alert"
            class="alert alert-soft alert-warning"
        >
            <i data-lucide="clock-alert" class="size-4 shrink-0"></i>
            <span>
                <strong>Obra atrasada.</strong>
                A conclusão estava prevista para <?= Formato::data($obra['dataPrevista']) ?>,
                há <?= (int) $obra['diasAtraso'] ?> dia(s).
            </span>
        </div>
    <?php endif; ?>

    <!-- ===== Números principais ===== -->

    <!-- stats do daisyUI: caixas de "título / número grande / descrição".
         No celular uma embaixo da outra (stats-vertical); a partir de "md", lado a lado. -->
    <div class="stats stats-vertical md:stats-horizontal w-full bg-base-100 shadow-sm">

        <!-- RN08: a potência não é digitada; o modelo soma quantidade × potência dos módulos ÷ 1000 -->
        <div class="stat">
            <div class="stat-figure text-primary">
                <i data-lucide="sun" class="size-7"></i>
            </div>
            <div class="stat-title">Potência da usina</div>
            <?php if ((float) $obra['potenciaKwp'] > 0): ?>
                <div class="stat-value text-2xl tabular-nums"><?= Formato::valor($obra['potenciaKwp']) ?> kWp</div>
                <div class="stat-desc">Calculada pelos módulos da obra</div>
            <?php else: ?>
                <div class="stat-value text-2xl text-base-content/40">—</div>
                <div class="stat-desc">Nenhum módulo registrado</div>
            <?php endif; ?>
        </div>

        <div class="stat">
            <div class="stat-title">Valor do contrato</div>
            <div class="stat-value text-2xl tabular-nums">R$ <?= Formato::valor($obra['valorContrato']) ?></div>
            <div class="stat-desc">Assinado em <?= Formato::data($obra['dataContrato']) ?></div>
        </div>

        <!-- RN09: dias entre o protocolo e a aprovação -->
        <div class="stat">
            <div class="stat-title">Homologação</div>
            <?php if ($obra['diasHomologacao'] !== null): ?>
                <div class="stat-value text-2xl tabular-nums"><?= (int) $obra['diasHomologacao'] ?> dia(s)</div>
                <div class="stat-desc">Do protocolo à aprovação</div>
            <?php elseif ($obra['dataProtocolo'] !== null): ?>
                <div class="stat-value text-2xl">Aguardando</div>
                <div class="stat-desc">Protocolada em <?= Formato::data($obra['dataProtocolo']) ?></div>
            <?php else: ?>
                <div class="stat-value text-2xl text-base-content/40">—</div>
                <div class="stat-desc">Ainda não protocolada</div>
            <?php endif; ?>
        </div>

        <!-- Conclusão: a data real, se já terminou; senão, a prevista -->
        <div class="stat">
            <div class="stat-title"><?= $concluida ? 'Concluída em' : 'Conclusão prevista' ?></div>
            <div class="stat-value text-2xl tabular-nums">
                <?= Formato::data($concluida ? $obra['dataConclusao'] : $obra['dataPrevista']) ?>
            </div>
            <?php if ($concluida): ?>
                <div class="stat-desc">Prevista para <?= Formato::data($obra['dataPrevista']) ?></div>
            <?php elseif ($obra['atrasada']): ?>
                <div class="stat-desc text-error">Atrasada há <?= (int) $obra['diasAtraso'] ?> dia(s)</div>
            <?php else: ?>
                <div class="stat-desc">Dentro do prazo</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== Andamento ===== -->
    <div class="card bg-base-100 shadow-sm">
        <div class="card-body">
            <h2 class="card-title text-base">Andamento</h2>

            <!-- Igual à tela de andamento: step-primary nas etapas que já aconteceram -->
            <ul class="steps steps-vertical sm:steps-horizontal w-full">
                <?php foreach ($etapas as $etapa => $data): ?>
                    <li class="step <?= $data !== null ? 'step-primary' : '' ?>">
                        <span class="text-sm">
                            <span class="font-medium"><?= $etapa ?></span>
                            <span class="text-base-content/60 tabular-nums sm:block">
                                <?= $data !== null ? Formato::data($data) : 'pendente' ?>
                            </span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- ===== Local, cliente e engenheiro ===== -->

    <!-- Três cartões: um embaixo do outro no celular, três colunas a partir de "lg" -->
    <div class="grid gap-4 lg:grid-cols-3">

        <div class="card bg-base-100 shadow-sm">
            <div class="card-body gap-3">
                <h2 class="card-title text-base">
                    <i data-lucide="map-pin" class="size-4 text-base-content/60"></i>
                    Local da instalação
                </h2>
                <!-- dl/dt/dd: a lista HTML de "nome: valor" -->
                <dl class="space-y-2 text-sm">
                    <div>
                        <dt class="text-base-content/60">Endereço</dt>
                        <dd>
                            <?= htmlspecialchars($obra['logradouro']) ?>, <?= htmlspecialchars($obra['numero']) ?><br>
                            <?= htmlspecialchars($obra['bairro']) ?> · <?= htmlspecialchars($obra['cidade']) ?>/<?= htmlspecialchars($obra['uf']) ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-base-content/60">Concessionária</dt>
                        <dd><?= htmlspecialchars($concessionaria['nome']) ?> (<?= htmlspecialchars($concessionaria['sigla']) ?>)</dd>
                    </div>
                    <!-- Duas informações curtas lado a lado -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <dt class="text-base-content/60" title="Número da unidade consumidora">Nº da UC</dt>
                            <dd class="tabular-nums"><?= htmlspecialchars($obra['numeroUc']) ?></dd>
                        </div>
                        <div>
                            <dt class="text-base-content/60">Ligação</dt>
                            <!-- ?? : se o valor gravado não estiver na lista, mostra ele mesmo -->
                            <dd><?= Obra::TIPOS_LIGACAO[$obra['tipoLigacao']] ?? htmlspecialchars($obra['tipoLigacao']) ?></dd>
                        </div>
                    </div>
                </dl>
            </div>
        </div>

        <div class="card bg-base-100 shadow-sm">
            <div class="card-body gap-3">
                <h2 class="card-title text-base">
                    <i data-lucide="user" class="size-4 text-base-content/60"></i>
                    Cliente
                </h2>
                <dl class="space-y-2 text-sm">
                    <div>
                        <dt class="text-base-content/60">Nome</dt>
                        <dd class="font-medium"><?= htmlspecialchars($cliente['nome']) ?></dd>
                    </div>
                    <div>
                        <!-- RN01: CPF (11 dígitos) ou CNPJ (14) -->
                        <dt class="text-base-content/60"><?= strlen($cliente['cpfCnpj']) === 11 ? 'CPF' : 'CNPJ' ?></dt>
                        <dd class="tabular-nums"><?= Formato::cpfCnpj($cliente['cpfCnpj']) ?></dd>
                    </div>
                    <div>
                        <dt class="text-base-content/60">Contato</dt>
                        <dd>
                            <!-- tel: e mailto: abrem o discador e o programa de e-mail -->
                            <a href="tel:<?= htmlspecialchars($cliente['telefone']) ?>" class="link link-hover tabular-nums">
                                <?= Formato::telefone($cliente['telefone']) ?>
                            </a>
                            <?php if ($cliente['email'] !== null): ?>
                                <br>
                                <a href="mailto:<?= htmlspecialchars($cliente['email']) ?>" class="link link-hover break-all">
                                    <?= htmlspecialchars($cliente['email']) ?>
                                </a>
                            <?php endif; ?>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="card bg-base-100 shadow-sm">
            <div class="card-body gap-3">
                <h2 class="card-title text-base">
                    <i data-lucide="hard-hat" class="size-4 text-base-content/60"></i>
                    Engenheiro responsável
                </h2>
                <dl class="space-y-2 text-sm">
                    <div>
                        <dt class="text-base-content/60">Nome</dt>
                        <dd class="font-medium"><?= htmlspecialchars($engenheiro['nome']) ?></dd>
                    </div>
                    <div>
                        <dt class="text-base-content/60">CREA</dt>
                        <dd><?= htmlspecialchars($engenheiro['crea']) ?></dd>
                    </div>
                    <div>
                        <dt class="text-base-content/60">Contato</dt>
                        <dd>
                            <a href="tel:<?= htmlspecialchars($engenheiro['telefone']) ?>" class="link link-hover tabular-nums">
                                <?= Formato::telefone($engenheiro['telefone']) ?>
                            </a>
                            <?php if ($engenheiro['email'] !== null): ?>
                                <br>
                                <a href="mailto:<?= htmlspecialchars($engenheiro['email']) ?>" class="link link-hover break-all">
                                    <?= htmlspecialchars($engenheiro['email']) ?>
                                </a>
                            <?php endif; ?>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    <div>
        <a
            href="index.php?pagina=obras"
            class="btn btn-ghost"
        >
            <i data-lucide="arrow-left" class="size-4"></i>
            Voltar para as obras
        </a>
    </div>
</div>
