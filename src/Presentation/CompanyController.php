<?php

declare(strict_types=1);

namespace CompanyInfo\Presentation;

use CompanyInfo\Application\CompanyService;
use CompanyInfo\Domain\CompanyIdentifierParser;
use CompanyInfo\Presentation\Http\Request;
use CompanyInfo\Presentation\Http\Response;

final readonly class CompanyController
{
    public function __construct(private CompanyService $companyService) {}

    public function findCompany(Request $request, string $rawId): Response
    {
        try {
            $identifier = CompanyIdentifierParser::parse($rawId);
        } catch (\InvalidArgumentException) {
            return Response::json(['error' => 'Invalid INN or OGRN'], 400);
        }

        $company = $this->companyService->findCompanyByIdentifier($identifier);

        if ($company === null) {
            return Response::json(['error' => 'Company not found'], 404);
        }

        return Response::json([
            'name' => $company->fullName,
            'inn' => $company->inn,
            'ogrn' => $company->ogrn,
            'status' => $company->status,
            'legalAddress' => $company->legalAddress,
        ], 200);
    }

    public function findFinances(Request $request, string $rawId): Response
    {
        try {
            $identifier = CompanyIdentifierParser::parse($rawId);
        } catch (\InvalidArgumentException) {
            return Response::json(['error' => 'Invalid INN or OGRN'], 400);
        }

        $finances = $this->companyService->findFinancesByIdentifier($identifier);

        if ($finances === null) {
            return Response::json(['error' => 'Finances not found'], 404);
        }

        return Response::json([
            'company' => $finances->company,
            'statements' => $finances->statements,
            'bo.nalog.ru' => $finances->boNalog
        ], 200);
    }
}
