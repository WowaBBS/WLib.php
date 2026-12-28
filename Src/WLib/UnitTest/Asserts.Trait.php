<?
//****************************************************************
// Compatibility layer. The assertions themselves now live in
// WLib\UnitTest\C_Assert (methods without the "Assert" prefix);
// this trait keeps the old names for existing tests.
//
// The return convention is unchanged: True means "the check failed".

Trait Trait_UnitTest_Asserts
{
  Function _Assert():\WLib\UnitTest\C_Assert
  {
    Return \WLib\UnitTest\C_Assert::Get();
  }

  Function Assert                ($Assertion                 ,$Message='') { Return $this->_Assert()->Ok              ($Assertion                 ,$Message); }
  Function AssertTrue            ($Assertion                 ,$Message='') { Return $this->_Assert()->True            ($Assertion                 ,$Message); }
  Function AssertFalse           ($Assertion                 ,$Message='') { Return $this->_Assert()->False           ($Assertion                 ,$Message); }
  Function AssertNull            ($Value                     ,$Message='') { Return $this->_Assert()->Null            ($Value                     ,$Message); }
  Function AssertEquals          ($Expected ,$Actual         ,$Message='') { Return $this->_Assert()->Equals          ($Expected ,$Actual         ,$Message); }
  Function AssertEqualsWithDelta ($Expected ,$Actual ,$Delta ,$Message='') { Return $this->_Assert()->EqualsWithDelta ($Expected ,$Actual ,$Delta ,$Message); }
  Function AssertSame            ($Expected ,$Actual         ,$Message='') { Return $this->_Assert()->Same            ($Expected ,$Actual         ,$Message); }
  Function AssertNotSame         ($Expected ,$Actual         ,$Message='') { Return $this->_Assert()->NotSame         ($Expected ,$Actual         ,$Message); }

  Function AssertThrows($CallBack, $Class=\Throwable::class, $ExceptionMessage=Null, $ExceptionCode=Null, $Message='')
  {
    Return $this->_Assert()->Throws($CallBack, $Class, $ExceptionMessage, $ExceptionCode, $Message);
  }
}
