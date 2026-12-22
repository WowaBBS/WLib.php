<?
  Use WLib\UnitTest\Attr\A_DataProvider As DataProvider;

  Class Test_UnitTest_Attr_ProviderError Extends C_UnitTest_Case
  {
    Const Is_Fixture=True;

    #[DataProvider('MissingProvider')]
    Function TestMissingProvider()
    {
      Return $this->AssertTrue(False);
    }

    #[DataProvider('EmptyProvider')]
    Function TestEmptyProvider()
    {
      Return $this->AssertTrue(False);
    }

    Static Function EmptyProvider():Array
    {
      Return [];
    }
  }
