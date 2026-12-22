<?
  Use WLib\UnitTest\Attr\A_Skip As Skip;

  #[Skip('class skip')]
  Class Test_UnitTest_Attr_SkipClass Extends C_UnitTest_Case
  {
    Const Is_Fixture=True;

    Function TestRun()
    {
      Return $this->AssertTrue(False, 'must be skipped');
    }
  }
