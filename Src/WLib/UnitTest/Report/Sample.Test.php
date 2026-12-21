<?
  Class Test_UnitTest_Report_Sample Extends C_UnitTest_Case
  {
    Const Is_Fixture=True;

    Function Test_Pass()      { Return $this->AssertTrue(True); }
    Function Test_Fail()      { Return $this->AssertTrue(False); }
    Function Test_Exception() { Throw New \RuntimeException('Sample exception'); }
  }
