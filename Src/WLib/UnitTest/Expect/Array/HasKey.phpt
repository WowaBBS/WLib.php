<?
NameSpace WLib\UnitTest\Expect\Array;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_HasKey Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Array';
  Const Name ='HasKey';
  Const Names=['HasKey'];

  Var $Key=Null;

  Function __Construct(Array $Args=[])
  {
    $this->Key=$Args['Key']?? Null;
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    Return New Self(['Key'=>$Args[0]?? Null]);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    If(Is_Array($Actual))
    {
      If(Array_Key_Exists($this->Key, $Actual))
        Return $this->_Pass();
      Return $this->_Fail($Path, $Actual, ['does not have key ', $this->Key]);
    }
    If($Actual InstanceOf \ArrayAccess)
    {
      If($Actual->OffsetExists($this->Key))
        Return $this->_Pass();
      Return $this->_Fail($Path, $Actual, ['does not have key ', $this->Key]);
    }
    Return $this->_Fail($Path, $Actual, 'expected an array or ArrayAccess, got '.GetType($Actual));
  }

  Function Describe():Array { Return ['has key ', $this->Key]; }

  Function ToArray():Array { Return [Self::Name, $this->Key]; }
}
