<?
  Use WLib\UnitTest\Attr\A_DataProvider As DataProvider;

  Use \WLib\UnitTest\Assert;

  Class Test_UnitTest_Attr_ProviderError Extends C_UnitTest_Case
  {
    Const Is_Fixture=True;

    #[DataProvider('MissingProvider')]
    Function TestMissingProvider()
    {
      Return Assert::True(False);
    }

    #[DataProvider('EmptyProvider')]
    Function TestEmptyProvider()
    {
      Return Assert::True(False);
    }

    Static Function EmptyProvider():Array
    {
      Return [];
    }
  }
