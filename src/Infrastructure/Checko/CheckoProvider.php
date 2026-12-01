<?php

declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Checko;

use CompanyInfo\Application\CompanyProviderInterface;
use CompanyInfo\Application\Dto\CompanyDto;
use CompanyInfo\Application\Dto\FinancesDto;
use CompanyInfo\Domain\CompanyIdentifierInterface;

final readonly class CheckoProvider implements CompanyProviderInterface
{
    public function __construct(
        private CheckoClient $client,
        private CheckoMapper $mapper = new CheckoMapper(),
    ) {}

    public function findCompanyByIdentifier(CompanyIdentifierInterface $identifier): ?CompanyDto
    {
        $endpoint = $identifier->isIndividual() ? '/entrepreneur' : '/company';

        $json = $this->client->get($endpoint, $identifier->toQuery());
        $data = $json['data'] ?? null;

        if (!is_array($data) || $data === []) {
            return null;
        }

        return $this->mapper->companyMap($identifier, $data);
    }

    public function findFinancesByIdentifier(CompanyIdentifierInterface $identifier): ?FinancesDto {

        $json = $this->client->get('/finances', $identifier->toQuery());

        $data = $json['data'] ?? null;

        if ($json === null || !is_array($data) || $data === []) {
            return null;
        }

        return $this->mapper->financesMap($json);
    }
}
