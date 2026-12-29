<?
  Use WLib\UnitTest\Attr\A_Skip As Skip;

  Use \WLib\UnitTest\Assert;

  #[Skip('class skip')]
  Class Test_UnitTest_Attr_SkipClass Extends C_UnitTest_Case
  {
    Const Is_Fixture=True;

    Function TestRun()
    {
      Return Assert::True(False, 'must be skipped');
    }
  }
