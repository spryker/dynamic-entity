<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\DynamicEntity\Business\Reader;

use Generated\Shared\Transfer\DynamicEntityCollectionRequestTransfer;
use Generated\Shared\Transfer\DynamicEntityCollectionTransfer;
use Generated\Shared\Transfer\DynamicEntityConfigurationCollectionTransfer;
use Generated\Shared\Transfer\DynamicEntityConfigurationTransfer;
use Generated\Shared\Transfer\DynamicEntityCriteriaTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use Spryker\Zed\DynamicEntity\Business\Builder\DynamicEntityRelationConfigurationTreeBuilderInterface;
use Spryker\Zed\DynamicEntity\Business\Configuration\DynamicEntityConfigurationResponse;
use Spryker\Zed\DynamicEntity\Business\Configuration\DynamicEntityConfigurationResponseInterface;
use Spryker\Zed\DynamicEntity\Business\Exception\DynamicEntityConfigurationNotFoundException;
use Spryker\Zed\DynamicEntity\Business\Mapper\DynamicEntityMapperInterface;
use Spryker\Zed\DynamicEntity\Business\Validator\DynamicEntityConfigurationTreeValidatorInterface;
use Spryker\Zed\DynamicEntity\Persistence\DynamicEntityRepositoryInterface;

class DynamicEntityReader implements DynamicEntityReaderInterface
{
    /**
     * @var string
     */
    protected const ERROR_MESSAGE_CONFIGURATION_NOT_FOUND = 'dynamic_entity.validation.configuration_not_found';

    /**
     * @var string
     */
    protected const PLACEHOLDER_ALIAS_NAME = '%aliasName%';

    protected DynamicEntityRepositoryInterface $repository;

    protected DynamicEntityMapperInterface $dynamicEntityMapper;

    protected DynamicEntityConfigurationTreeValidatorInterface $dynamicEntityConfigurationTreeValidator;

    protected DynamicEntityRelationConfigurationTreeBuilderInterface $dynamicEntityRelationTreeBuilder;

    public function __construct(
        DynamicEntityRepositoryInterface $repository,
        DynamicEntityMapperInterface $dynamicEntityMapper,
        DynamicEntityConfigurationTreeValidatorInterface $dynamicEntityConfigurationTreeValidator,
        DynamicEntityRelationConfigurationTreeBuilderInterface $dynamicEntityRelationTreeBuilder
    ) {
        $this->repository = $repository;
        $this->dynamicEntityMapper = $dynamicEntityMapper;
        $this->dynamicEntityConfigurationTreeValidator = $dynamicEntityConfigurationTreeValidator;
        $this->dynamicEntityRelationTreeBuilder = $dynamicEntityRelationTreeBuilder;
    }

    public function getEntityCollection(DynamicEntityCriteriaTransfer $dynamicEntityCriteriaTransfer): DynamicEntityCollectionTransfer
    {
        $dynamicEntityConfigurationCollectionTransfer = $this->repository->getDynamicEntityConfigurationByDynamicEntityCriteria(
            $dynamicEntityCriteriaTransfer,
        );

        $errorTransfer = $this->dynamicEntityConfigurationTreeValidator->validateDynamicEntityConfigurationCollection(
            $dynamicEntityConfigurationCollectionTransfer,
            $dynamicEntityCriteriaTransfer,
        );

        if ($errorTransfer !== null) {
            return (new DynamicEntityCollectionTransfer())
                ->addError($errorTransfer);
        }

        $dynamicEntityConfigurationTransfer = $this->dynamicEntityRelationTreeBuilder
            ->buildDynamicEntityConfigurationTransferTree(
                $dynamicEntityCriteriaTransfer,
                $dynamicEntityConfigurationCollectionTransfer,
            );

        if ($dynamicEntityConfigurationTransfer === null) {
            $errorTransfer = $this->createConfigurationNotFoundErrorTransfer(
                $dynamicEntityCriteriaTransfer->getDynamicEntityConditionsOrFail()->getTableAliasOrFail(),
            );

            return (new DynamicEntityCollectionTransfer())
                ->addError($errorTransfer);
        }

        return $this->getEntityCollectionByConfiguration($dynamicEntityCriteriaTransfer, $dynamicEntityConfigurationTransfer);
    }

    /**
     * @throws \Spryker\Zed\DynamicEntity\Business\Exception\DynamicEntityConfigurationNotFoundException
     */
    public function getDynamicEntityConfigurationTransferTree(
        DynamicEntityCollectionRequestTransfer $dynamicEntityCollectionRequestTransfer
    ): DynamicEntityConfigurationResponseInterface {
        $dynamicEntityCriteriaTransfer = $this->dynamicEntityMapper->mapDynamicEntityCollectionRequestTransferToDynamicEntityCriteriaTransfer($dynamicEntityCollectionRequestTransfer);

        $dynamicEntityConfigurationCollectionTransfer = $this->getDynamicEntityConfigurationCollection($dynamicEntityCriteriaTransfer);

        $errorTransfer = $this->dynamicEntityConfigurationTreeValidator
            ->validateDynamicEntityCollectionRequestByDynamicEntityConfigurationCollection(
                $dynamicEntityCollectionRequestTransfer,
                $dynamicEntityConfigurationCollectionTransfer,
            );

        $dynamicEntityConfigurationResponse = new DynamicEntityConfigurationResponse();
        if ($errorTransfer !== null) {
            return $dynamicEntityConfigurationResponse->addErrorTransfer($errorTransfer);
        }

        $dynamicEntityConfigurationTransfer = $this->dynamicEntityRelationTreeBuilder->buildDynamicEntityConfigurationTransferTree(
            $dynamicEntityCriteriaTransfer,
            $dynamicEntityConfigurationCollectionTransfer,
        );

        if ($dynamicEntityConfigurationTransfer === null) {
            throw new DynamicEntityConfigurationNotFoundException();
        }

        $dynamicEntityConfigurationResponse->setDynamicConfigurationTransfer($dynamicEntityConfigurationTransfer);

        return $dynamicEntityConfigurationResponse;
    }

    protected function getDynamicEntityConfigurationCollection(
        DynamicEntityCriteriaTransfer $dynamicEntityCriteriaTransfer
    ): DynamicEntityConfigurationCollectionTransfer {
        return $this->repository->getDynamicEntityConfigurationByDynamicEntityCriteria(
            $dynamicEntityCriteriaTransfer,
        );
    }

    protected function getEntityCollectionByConfiguration(
        DynamicEntityCriteriaTransfer $dynamicEntityCriteriaTransfer,
        DynamicEntityConfigurationTransfer $dynamicEntityConfigurationTransfer
    ): DynamicEntityCollectionTransfer {
        $dynamicEntityCollectionTransfer = $this->repository->getEntities(
            $dynamicEntityCriteriaTransfer,
            $dynamicEntityConfigurationTransfer,
        );

        if ($dynamicEntityConfigurationTransfer->getChildRelations()->count() === 0) {
            return $dynamicEntityCollectionTransfer;
        }

        return $this->getEntitiesWithChild(
            $dynamicEntityConfigurationTransfer,
            $dynamicEntityCollectionTransfer,
            $this->dynamicEntityMapper->getDynamicEntityConfigurationRelationMappedFields($dynamicEntityConfigurationTransfer, []),
        );
    }

    /**
     * @param array<string, array<string, array<string, string>>> $childMapping
     */
    protected function getEntitiesWithChild(
        DynamicEntityConfigurationTransfer $dynamicEntityConfigurationTransfer,
        DynamicEntityCollectionTransfer $dynamicEntityCollectionTransfer,
        array $childMapping
    ): DynamicEntityCollectionTransfer {
        if ($dynamicEntityCollectionTransfer->getDynamicEntities()->count() === 0) {
            return $dynamicEntityCollectionTransfer;
        }

        foreach ($dynamicEntityConfigurationTransfer->getChildRelations() as $childRelations) {
            $foreignKeyFieldMappingArray = array_filter($this->dynamicEntityMapper->getForeignKeysGroupedByChildFileldName(
                $childRelations,
                $dynamicEntityCollectionTransfer,
            ));

            // Without foreign key values the child query has no filter and would load the whole child table.
            if ($foreignKeyFieldMappingArray === []) {
                continue;
            }

            $childDynamicEntityCollectionTransfer = $this->repository->getEntities(
                new DynamicEntityCriteriaTransfer(),
                $childRelations->getChildDynamicEntityConfigurationOrFail(),
                $foreignKeyFieldMappingArray,
            );

            $childDynamicEntityCollectionTransfer = $this->getEntitiesWithChild(
                $childRelations->getChildDynamicEntityConfigurationOrFail(),
                $childDynamicEntityCollectionTransfer,
                $childMapping,
            );

            $dynamicEntityCollectionTransfer = $this->dynamicEntityMapper->mapChildDynamicEntityCollectionTransferToDynamicEntityCollectionTransfer(
                $dynamicEntityCollectionTransfer,
                $childDynamicEntityCollectionTransfer,
                $childRelations,
            );
        }

        return $dynamicEntityCollectionTransfer;
    }

    protected function createConfigurationNotFoundErrorTransfer(string $tableAlias): ErrorTransfer
    {
        return (new ErrorTransfer())
            ->setMessage(static::ERROR_MESSAGE_CONFIGURATION_NOT_FOUND)
            ->setParameters([
                static::PLACEHOLDER_ALIAS_NAME => $tableAlias,
            ]);
    }
}
