<?
  Use \WLib\UnitTest\Assert;

  Class Test_UnitTest_Report_Sample Extends C_UnitTest_Case
  {
    Const Is_Fixture=True;

    Function Test_Pass()      { Return Assert::True(True); }
    Function Test_Fail()      { Return Assert::True(False); }
    Function Test_Exception() { Throw New \RuntimeException('Sample exception'); }
  }
