<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DynamicEntity;

use ArrayObject;
use Codeception\Actor;
use Generated\Shared\Transfer\DynamicEntityCollectionRequestTransfer;
use Generated\Shared\Transfer\DynamicEntityCollectionTransfer;
use Generated\Shared\Transfer\DynamicEntityConditionsTransfer;
use Generated\Shared\Transfer\DynamicEntityConfigurationCollectionRequestTransfer;
use Generated\Shared\Transfer\DynamicEntityConfigurationTransfer;
use Generated\Shared\Transfer\DynamicEntityCriteriaTransfer;
use Generated\Shared\Transfer\DynamicEntityDefinitionTransfer;
use Generated\Shared\Transfer\DynamicEntityFieldConditionTransfer;
use Generated\Shared\Transfer\DynamicEntityFieldDefinitionTransfer;
use Generated\Shared\Transfer\DynamicEntityFieldValidationTransfer;
use Generated\Shared\Transfer\DynamicEntityTransfer;
use Orm\Zed\DynamicEntity\Persistence\SpyDynamicEntityConfiguration;
use Orm\Zed\DynamicEntity\Persistence\SpyDynamicEntityConfigurationQuery;
use Orm\Zed\DynamicEntity\Persistence\SpyDynamicEntityConfigurationRelation;
use Orm\Zed\DynamicEntity\Persistence\SpyDynamicEntityConfigurationRelationFieldMapping;
use Orm\Zed\DynamicEntity\Persistence\SpyDynamicEntityConfigurationRelationQuery;
use Propel\Runtime\Propel;
use Psr\Log\AbstractLogger;
use Spryker\Zed\DynamicEntity\Business\DynamicEntityFacade;
use Spryker\Zed\DynamicEntity\Business\DynamicEntityFacadeInterface;
use Spryker\Zed\DynamicEntity\Business\Indexer\DynamicEntityIndexer;

/**
 * Inherited Methods
 *
 * @method void wantTo($text)
 * @method void wantToTest($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause($vars = [])
 *
 * @SuppressWarnings(\SprykerTest\Zed\DynamicEntity\PHPMD)
 */
class DynamicEntityBusinessTester extends Actor
{
    use _generated\DynamicEntityBusinessTesterActions;

    /**
     * @var string
     */
    public const BAR_TABLE_ALIAS = 'BAR';

    /**
     * @var string
     */
    public const IN_FILTER_CONDITION = '{"in": ["BAR", "FOO"]}';

    /**
     * @var string
     */
    public const TABLE_ALIAS_FIELD_NAME = 'table_alias';

    /**
     * @var string
     */
    public const FOO_TABLE_ALIAS_1 = 'FOO';

    /**
     * @var string
     */
    public const TABLE_NAME = 'spy_dynamic_entity_configuration';

    /**
     * @var string
     */
    public const FOO_DEFINITION = '{"identifier":"id_dynamic_entity_configuration","fields":[{"fieldName":"id_dynamic_entity_configuration","fieldVisibleName":"id_dynamic_entity_configuration","isEditable":true,"isCreatable":false,"type":"integer","validation":{"isRequired":false}},{"fieldName":"table_alias","fieldVisibleName":"table_alias","type":"string","isEditable":true,"isCreatable":true,"validation":{"isRequired":false}},{"fieldName":"table_name","fieldVisibleName":"table_name","type":"string","isEditable":true,"isCreatable":true,"validation":{"isRequired":false}},{"fieldName":"is_active","fieldVisibleName":"is_active","isEditable":false,"isCreatable":true,"type":"boolean","validation":{"isRequired":false}},{"fieldName":"definition","fieldVisibleName":"definition","type":"string","isEditable":true,"isCreatable":true,"validation":{"isRequired":false}}]}';

    /**
     * @var string
     */
    public const TEST_TABLE_ALIAS = 'test_table_alias';

    /**
     * @var array<string>
     */
    public const RELATION_TEST_CHAINS = [
        'productAbstractProducts.productSearch',
        'productAbstractProducts.productStocks',
        'productAbstractProducts.productLocalizedAttributes.thisIsTest',
    ];

    public function _before(): void
    {
        DynamicEntityIndexer::resetCache();
    }

    public function createDynamicEntityConfigurationTransfer(
        ?string $tableName = null,
        ?string $tableAlias = null,
        ?int $id = null
    ): DynamicEntityConfigurationTransfer {
        $idDynamicEntityFieldDefinitionTransfer = (new DynamicEntityFieldDefinitionTransfer())
            ->setFieldName('id_test_table')
            ->setFieldVisibleName('id')
            ->setType('integer')
            ->setIsCreatable(false)
            ->setIsEditable(false)
            ->setValidation((new DynamicEntityFieldValidationTransfer())
                ->setIsRequired(false));

        $stringDynamicEntityFieldDefinitionTransfer = (new DynamicEntityFieldDefinitionTransfer())
            ->setFieldName('string_field')
            ->setFieldVisibleName('string_field')
            ->setType('string')
            ->setIsCreatable(true)
            ->setIsEditable(true)
            ->setValidation(
                (new DynamicEntityFieldValidationTransfer())
                    ->setIsRequired(true)
                    ->setMinLength(1)
                    ->setMaxLength(255),
            );

        $intDynamicEntityFieldDefinitionTransfer = (new DynamicEntityFieldDefinitionTransfer())
            ->setFieldName('int_field')
            ->setFieldVisibleName('int_field')
            ->setType('integer')
            ->setIsCreatable(true)
            ->setIsEditable(true)
            ->setValidation(
                (new DynamicEntityFieldValidationTransfer())
                    ->setIsRequired(true)
                    ->setMin(100)
                    ->setMax(255),
            );

        $boolDynamicEntityFieldDefinitionTransfer = (new DynamicEntityFieldDefinitionTransfer())
            ->setFieldName('bool_field')
            ->setFieldVisibleName('bool_field')
            ->setType('boolean')
            ->setIsCreatable(true)
            ->setIsEditable(true)
            ->setValidation(
                (new DynamicEntityFieldValidationTransfer())
                    ->setIsRequired(true),
            );

        $decimalDynamicEntityFieldDefinitionTransfer = (new DynamicEntityFieldDefinitionTransfer())
            ->setFieldName('decimal_field')
            ->setFieldVisibleName('decimal_field')
            ->setType('decimal')
            ->setIsCreatable(true)
            ->setIsEditable(true)
            ->setValidation(
                (new DynamicEntityFieldValidationTransfer())
                    ->setIsRequired(true)
                    ->setScale(2)
                    ->setPrecision(10),
            );

        $dynamicEntityDefinitionTransfer = (new DynamicEntityDefinitionTransfer())
            ->setIdentifier('id_test_table')
            ->setIsDeletable(true)
            ->addFieldDefinition($idDynamicEntityFieldDefinitionTransfer)
            ->addFieldDefinition($stringDynamicEntityFieldDefinitionTransfer)
            ->addFieldDefinition($intDynamicEntityFieldDefinitionTransfer)
            ->addFieldDefinition($boolDynamicEntityFieldDefinitionTransfer)
            ->addFieldDefinition($decimalDynamicEntityFieldDefinitionTransfer);

        $dynamicEntityConfigurationTransfer = (new DynamicEntityConfigurationTransfer())
            ->setIsActive(true)
            ->setTableAlias($tableAlias ?? 'test-table')
            ->setTableName($tableName ?? 'spy_test_table')
            ->setDynamicEntityDefinition($dynamicEntityDefinitionTransfer);

        if ($id) {
            $dynamicEntityConfigurationTransfer->setIdDynamicEntityConfiguration($id);
        }

        return $dynamicEntityConfigurationTransfer;
    }

    public function createDynamicEntityConfigurationCollectionRequestTransfer(
        ?string $tableName = null,
        ?string $tableAlias = null,
        ?int $id = null
    ): DynamicEntityConfigurationCollectionRequestTransfer {
        $dynamicEntityConfigurationCollectionRequestTransfer = new DynamicEntityConfigurationCollectionRequestTransfer();

        $dynamicEntityConfigurationTransfer = $this->createDynamicEntityConfigurationTransfer($tableName, $tableAlias, $id);

        $dynamicEntityConfigurationCollectionRequestTransfer->addDynamicEntityConfiguration($dynamicEntityConfigurationTransfer);

        return $dynamicEntityConfigurationCollectionRequestTransfer;
    }

    public function createDynamicEntityConfigurationCollectionRequestTransferByDynamicEntityFieldDefinitionTransfer(
        DynamicEntityFieldDefinitionTransfer $dynamicEntityFieldDefinitionTransfer
    ): DynamicEntityConfigurationCollectionRequestTransfer {
        $dynamicEntityDefinitionTransfer = (new DynamicEntityDefinitionTransfer())
            ->setIdentifier('id')
            ->addFieldDefinition($dynamicEntityFieldDefinitionTransfer);

        $dynamicEntityConfigurationTransfer = (new DynamicEntityConfigurationTransfer())
            ->setIsActive(true)
            ->setTableAlias('xxxx')
            ->setTableName('spy_xxxx')
            ->setDynamicEntityDefinition($dynamicEntityDefinitionTransfer);

        $dynamicEntityConfigurationCollectionRequestTransfer = new DynamicEntityConfigurationCollectionRequestTransfer();

        $dynamicEntityConfigurationCollectionRequestTransfer->addDynamicEntityConfiguration($dynamicEntityConfigurationTransfer);

        return $dynamicEntityConfigurationCollectionRequestTransfer;
    }

    public function findDynamicEntityConfigurationById(int $idDynamicEntityConfiguration): ?SpyDynamicEntityConfiguration
    {
        return $this->createSpyDynamicEntityConfigurationQuery()
            ->filterByIdDynamicEntityConfiguration($idDynamicEntityConfiguration)
            ->findOne();
    }

    public function findDynamicEntityConfiguration(string $tableAlias): ?SpyDynamicEntityConfiguration
    {
        return $this->createSpyDynamicEntityConfigurationQuery()
            ->filterByTableAlias($tableAlias)
            ->findOne();
    }

    public function createEntity(string $tableName, string $tableAlias): int
    {
        $spyDynamicEntityConfiguration = (new SpyDynamicEntityConfiguration())
            ->setIsActive(true)
            ->setTableAlias($tableAlias)
            ->setTableName($tableName)
            ->setDefinition(json_encode($this->createDefinitionArray()));

        $spyDynamicEntityConfiguration->save();

        return $spyDynamicEntityConfiguration->getIdDynamicEntityConfiguration();
    }

    /**
     * @return array<string, mixed>
     */
    public function createDefinitionArray(): array
    {
        return [
            'identifier' => 'id_test_table',
            'fields' => [
                [
                    'field_name' => 'id_test_table',
                    'field_visible_name' => 'id',
                    'type' => 'integer',
                    'is_creatable' => false,
                    'is_editable' => false,
                    'validation' => [
                        'is_required' => false,
                    ],
                ],
                [
                    'field_name' => 'string_field',
                    'field_visible_name' => 'string_field',
                    'type' => 'string',
                    'is_creatable' => true,
                    'is_editable' => true,
                    'validation' => [
                        'is_required' => true,
                        'min_length' => 1,
                        'max_length' => 255,
                    ],
                ],
                [
                    'field_name' => 'int_field',
                    'field_visible_name' => 'int_field',
                    'type' => 'integer',
                    'is_creatable' => true,
                    'is_editable' => true,
                    'validation' => [
                        'is_required' => true,
                        'min' => 100,
                        'max' => 255,
                    ],
                ],
                [
                    'field_name' => 'bool_field',
                    'field_visible_name' => 'bool_field',
                    'type' => 'boolean',
                    'is_creatable' => true,
                    'is_editable' => true,
                    'validation' => [
                        'is_required' => true,
                    ],
                ],
                [
                    'field_name' => 'decimal_field',
                    'field_visible_name' => 'decimal_field',
                    'type' => 'decimal',
                    'is_creatable' => true,
                    'is_editable' => true,
                    'validation' => [
                        'is_required' => true,
                        'scale' => 2,
                        'precision' => 10,
                    ],
                ],
            ],
        ];
    }

    public function getExpectedDefinition(): string
    {
        return <<<'EOT'
{"identifier":"id_test_table","isDeletable":true,"fields":[{"fieldName":"id_test_table","fieldVisibleName":"id","type":"integer","isCreatable":false,"isEditable":false,"validation":{"isRequired":false}},{"fieldName":"string_field","fieldVisibleName":"string_field","type":"string","isCreatable":true,"isEditable":true,"validation":{"isRequired":true,"minLength":1,"maxLength":255}},{"fieldName":"int_field","fieldVisibleName":"int_field","type":"integer","isCreatable":true,"isEditable":true,"validation":{"isRequired":true,"min":100,"max":255}},{"fieldName":"bool_field","fieldVisibleName":"bool_field","type":"boolean","isCreatable":true,"isEditable":true,"validation":{"isRequired":true}},{"fieldName":"decimal_field","fieldVisibleName":"decimal_field","type":"decimal","isCreatable":true,"isEditable":true,"validation":{"isRequired":true,"scale":2,"precision":10}}]}
EOT;
    }

    public function getDefinitionForDynamicEntityConfigurationRelation(): string
    {
        return <<<DEFINITION
{
  "identifier": "id_dynamic_entity_configuration_relation",
  "fields": [
    {
      "fieldName": "id_dynamic_entity_configuration_relation",
      "fieldVisibleName": "id_dynamic_entity_configuration_relation",
      "isEditable": false,
      "isCreatable": false,
      "type": "integer",
      "validation": {
        "isRequired": false
      }
    },
    {
      "fieldName": "fk_parent_dynamic_entity_configuration",
      "fieldVisibleName": "fk_parent_dynamic_entity_configuration",
      "type": "integer",
      "isEditable": true,
      "isCreatable": true,
      "validation": {
        "isRequired": true
      }
    },
    {
      "fieldName": "fk_child_dynamic_entity_configuration",
      "fieldVisibleName": "fk_child_dynamic_entity_configuration",
      "type": "integer",
      "isEditable": true,
      "isCreatable": true,
      "validation": {
        "isRequired": true
      }
    },
    {
      "fieldName": "name",
      "fieldVisibleName": "name",
      "type": "string",
      "isEditable": true,
      "isCreatable": true,
      "validation": {
        "isRequired": true
      }
    },
    {
      "fieldName": "is_editable",
      "fieldVisibleName": "is_editable",
      "isEditable": true,
      "isCreatable": true,
      "type": "boolean",
      "validation": {
        "isRequired": true
      }
    }
  ]
}
DEFINITION;
    }

    public function getDefinitionForDynamicEntityConfigurationRelationFieldMapping(): string
    {
        return <<<DEFINITION
{
  "identifier": "id_dynamic_entity_configuration_relation_field_mapping",
  "fields": [
    {
      "fieldName": "id_dynamic_entity_configuration_relation_field_mapping",
      "fieldVisibleName": "id_dynamic_entity_configuration_relation_field_mapping",
      "isEditable": false,
      "isCreatable": false,
      "type": "integer",
      "validation": {
        "isRequired": false
      }
    },
    {
      "fieldName": "fk_dynamic_entity_configuration_relation",
      "fieldVisibleName": "fk_dynamic_entity_configuration_relation",
      "type": "integer",
      "isEditable": true,
      "isCreatable": true,
      "validation": {
        "isRequired": true
      }
    },
    {
      "fieldName": "child_field_name",
      "fieldVisibleName": "child_field_name",
      "type": "string",
      "isEditable": true,
      "isCreatable": true,
      "validation": {
        "isRequired": true
      }
    },
    {
      "fieldName": "parent_field_name",
      "fieldVisibleName": "parent_field_name",
      "type": "string",
      "isEditable": true,
      "isCreatable": true,
      "validation": {
        "isRequired": true
      }
    }
  ]
}
DEFINITION;
    }

    public function createConfigRelationEntity(): SpyDynamicEntityConfiguration
    {
        $spyDynamicEntityConfigurationEntity = new SpyDynamicEntityConfiguration();
        $spyDynamicEntityConfigurationEntity->setIsActive(true)
            ->setTableAlias('de_configuration_relation')
            ->setTableName('spy_dynamic_entity_configuration_relation')
            ->setDefinition($this->getDefinitionForDynamicEntityConfigurationRelation())
            ->save();

        return $spyDynamicEntityConfigurationEntity;
    }

    /**
     * @return \SprykerTest\Zed\DynamicEntity\SpyDynamicEntityConfiguration
     */
    public function createConfigRelationFieldMappingEntity(): SpyDynamicEntityConfiguration
    {
        $spyDynamicEntityConfigurationEntity = new SpyDynamicEntityConfiguration();
        $spyDynamicEntityConfigurationEntity->setIsActive(true)
            ->setTableAlias('de_configuration_relation_field_mapping')
            ->setTableName('spy_dynamic_entity_configuration_relation_field_mapping')
            ->setDefinition($this->getDefinitionForDynamicEntityConfigurationRelationFieldMapping())
            ->save();

        return $spyDynamicEntityConfigurationEntity;
    }

    public function createRelationWithFieldMapping(
        string $name,
        string $parentFieldName,
        int $parentFieldId,
        string $childFieldName,
        int $childFieldId
    ): void {
        $relationEntity = new SpyDynamicEntityConfigurationRelation();
        $relationEntity->setName($name)
            ->setFkParentDynamicEntityConfiguration((int)$parentFieldId)
            ->setFkChildDynamicEntityConfiguration((int)$childFieldId)
            ->setIsEditable(true)
            ->save();

        (new SpyDynamicEntityConfigurationRelationFieldMapping())
            ->setFkDynamicEntityConfigurationRelation($relationEntity->getIdDynamicEntityConfigurationRelation())
            ->setChildFieldName($childFieldName)
            ->setParentFieldName($parentFieldName)
            ->save();
    }

    public function createRelationWithoutFieldMapping(string $name, int $idParentConfiguration, int $idChildConfiguration): void
    {
        (new SpyDynamicEntityConfigurationRelation())
            ->setName($name)
            ->setFkParentDynamicEntityConfiguration($idParentConfiguration)
            ->setFkChildDynamicEntityConfiguration($idChildConfiguration)
            ->setIsEditable(true)
            ->save();
    }

    /**
     * Creates the chain `$parentTableAlias` -> configuration relations -> relation field mappings.
     */
    public function createDynamicEntityConfigurationWithChildAndGrandChildRelations(
        string $parentTableAlias,
        string $childRelationName,
        string $grandChildRelationName
    ): void {
        $childConfigurationEntity = $this->createConfigRelationEntity();
        $grandChildConfigurationEntity = $this->createConfigRelationFieldMappingEntity();

        $this->createRelationWithFieldMapping(
            $childRelationName,
            'id_dynamic_entity_configuration',
            $this->findDynamicEntityConfiguration($parentTableAlias)->getIdDynamicEntityConfiguration(),
            'fk_parent_dynamic_entity_configuration',
            $childConfigurationEntity->getIdDynamicEntityConfiguration(),
        );
        $this->createRelationWithFieldMapping(
            $grandChildRelationName,
            'id_dynamic_entity_configuration_relation',
            $childConfigurationEntity->getIdDynamicEntityConfiguration(),
            'fk_dynamic_entity_configuration_relation',
            $grandChildConfigurationEntity->getIdDynamicEntityConfiguration(),
        );
    }

    /**
     * Runs the callback and returns the SQL statements it executed that select from the given table.
     *
     * @return list<string>
     */
    public function collectQueriesSelectingFromTable(string $tableName, callable $callback): array
    {
        $queryCollector = new class extends AbstractLogger {
            /**
             * @var list<string>
             */
            public array $queries = [];

            /**
             * @param mixed $level
             * @param \Stringable|string $message
             * @param array<mixed> $context
             */
            public function log($level, $message, array $context = []): void
            {
                $this->queries[] = (string)$message;
            }
        };

        /** @var \Propel\Runtime\Connection\ConnectionWrapper $connection */
        $connection = Propel::getConnection();
        $originalLogger = $connection->getLogger();
        $wasInDebugMode = $connection->isInDebugMode();
        $connection->setLogger($queryCollector);
        $connection->useDebug(true);

        try {
            $callback();
        } finally {
            $connection->setLogger($originalLogger);
            $connection->useDebug($wasInDebugMode);
        }

        $tablePattern = sprintf('/\\bFROM\\s+[`"]?%s[`"]?(\\s|$)/i', preg_quote($tableName, '/'));

        return array_values(array_filter(
            $queryCollector->queries,
            fn (string $query): bool => preg_match($tablePattern, $query) === 1,
        ));
    }

    public function getDynamicEntityFromCollectionByFieldNameAndValue(
        DynamicEntityCollectionTransfer $dynamicEntityCollectionTransfer,
        string $fieldName,
        string $value
    ): ?DynamicEntityTransfer {
        foreach ($dynamicEntityCollectionTransfer->getDynamicEntities() as $dynamicEntity) {
            $fieldValue = $dynamicEntity->getFields()[$fieldName] ?? null;
            if ($fieldValue === $value) {
                return $dynamicEntity;
            }
        }

        return null;
    }

    public function createDynamicEntityConfigurationWithRelationAndFieldMapping(
        string $parentTableAlias,
        string $relationName,
        string $parentConfigurationIdField,
        string $childConfigurationIdField
    ): SpyDynamicEntityConfiguration {
        $dynamicEntityConfigurationRelationEntity = $this->createConfigRelationEntity();
        $dynamicEntityConfigurationEntity = $this->findDynamicEntityConfiguration($parentTableAlias);

        $this->createRelationWithFieldMapping(
            $relationName,
            $parentConfigurationIdField,
            $dynamicEntityConfigurationEntity->getIdDynamicEntityConfiguration(),
            $childConfigurationIdField,
            $dynamicEntityConfigurationRelationEntity->getIdDynamicEntityConfiguration(),
        );

        return $dynamicEntityConfigurationEntity;
    }

    public function createDynamicEntityCollectionRequestTransfer(string $tableAlias): DynamicEntityCollectionRequestTransfer
    {
        $dynamicEntityCollectionRequestTransfer = new DynamicEntityCollectionRequestTransfer();
        $dynamicEntityCollectionRequestTransfer->setTableAlias($tableAlias);
        $dynamicEntityCollectionRequestTransfer->setIsTransactional(true);

        return $dynamicEntityCollectionRequestTransfer;
    }

    public function haveDynamicEntityCriteriaTransfer(
        string $tableAlias,
        ?string $filterCondition = null
    ): DynamicEntityCriteriaTransfer {
        $dynamicEntityConditionTransfer = (new DynamicEntityConditionsTransfer())
            ->setTableAlias($tableAlias);

        if ($filterCondition) {
            $dynamicEntityConditionTransfer->addFieldCondition(
                (new DynamicEntityFieldConditionTransfer())
                    ->setName('table_alias')
                    ->setValue($filterCondition),
            );
        }

        return (new DynamicEntityCriteriaTransfer())
            ->setDynamicEntityConditions($dynamicEntityConditionTransfer);
    }

    public function createDynamicEntityFacade(): DynamicEntityFacadeInterface
    {
        return new DynamicEntityFacade();
    }

    public function createDynamicEntityConfigurationEntity(string $tableName, string $tableAlias, string $definition): void
    {
        (new SpyDynamicEntityConfiguration())
            ->setIsActive(true)
            ->setTableName($tableName)
            ->setTableAlias($tableAlias)
            ->setDefinition($definition)
            ->setDefinition($definition)
            ->save();
    }

    public function getDynamicEntityConfigurationRelationEntityByRelation(string $relationName): SpyDynamicEntityConfigurationRelation
    {
        return SpyDynamicEntityConfigurationRelationQuery::create()
            ->filterByName($relationName)
            ->find()
            ->getData()[0];
    }

    public function getDynamicEntityConfigurationByTableAlias(string $tableAlias): SpyDynamicEntityConfiguration
    {
        return SpyDynamicEntityConfigurationQuery::create()
            ->filterByTableAlias($tableAlias)
            ->find()
            ->getData()[0];
    }

    public function getDynamicEntityConfigurationByTableName(string $tableName): SpyDynamicEntityConfiguration
    {
        return SpyDynamicEntityConfigurationQuery::create()
            ->filterByTableName($tableName)
            ->find()
            ->getData()[0];
    }

    public function getDynamicEntityConfigurationByIdDynamicEntityConfiguration(int $idDynamicEntityConfiguration): SpyDynamicEntityConfiguration
    {
        return SpyDynamicEntityConfigurationQuery::create()
            ->filterByIdDynamicEntityConfiguration($idDynamicEntityConfiguration)
            ->find()
            ->getData()[0];
    }

    public function getDynamicEntityConfigurationRelationByIdDynamicEntityConfigurationRelation(
        int $idDynamicEntityConfigurationRelation
    ): SpyDynamicEntityConfigurationRelation {
        return SpyDynamicEntityConfigurationRelationQuery::create()
            ->filterByIdDynamicEntityConfigurationRelation($idDynamicEntityConfigurationRelation)
            ->find()
            ->getData()[0];
    }

    public function createDynamicEntityCollectionRequestTransferWithComplexData(): DynamicEntityCollectionRequestTransfer
    {
        $dynamicEntityCollectionRequestTransfer = $this
            ->createDynamicEntityCollectionRequestTransfer(static::TEST_TABLE_ALIAS);

        $dynamicEntityCollectionRequestTransfer->setDynamicEntities(new ArrayObject([
            $this->createDynamicEntityTransferWithComplexTestFields(),
        ]));

        return $dynamicEntityCollectionRequestTransfer;
    }

    protected function createDynamicEntityTransferWithComplexTestFields(): DynamicEntityTransfer
    {
        return (new DynamicEntityTransfer())
            ->setFields([
                'productAbstractProducts' => [
                    [
                        'test_field' => 'test_value',
                        'productSearch' => [
                            [
                                'test_field' => 'test_value',
                            ],
                        ],
                        'productStocks' => [
                            [
                                'test_field' => 'test_value',
                            ],
                        ],
                        'productLocalizedAttributes' => [
                            [
                                'test_field' => 'test_value',
                                'thisIsTest' => [
                                    [
                                        'test_field' => 'test_value',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ]);
    }

    protected function createSpyDynamicEntityConfigurationQuery(): SpyDynamicEntityConfigurationQuery
    {
        return new SpyDynamicEntityConfigurationQuery();
    }
}
