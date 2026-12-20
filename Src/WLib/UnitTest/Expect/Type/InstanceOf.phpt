<?
NameSpace WLib\UnitTest\Expect\Type;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_InstanceOf Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Type';
  Const Name ='InstanceOf';
  Const Names=['InstanceOf'];

  Var $Class='';

  Function __Construct(Array $Args=[])
  {
    $this->Class=(String)($Args['Class']?? '');
    If($this->Class===''
      || (!Class_Exists($this->Class) && !Interface_Exists($this->Class)))
      Throw New \InvalidArgumentException('Unknown class or interface '.$this->Class);
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    Return New Self(['Class'=>$Args[0]?? '']);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    If($Actual InstanceOf $this->Class)
      Return $this->_Pass();
    If(!Is_Object($Actual))
      Return $this->_Fail($Path, $Actual, 'expected an object, got '.GetType($Actual));
    Return $this->_Fail($Path, $Actual, 'expected instance of '.$this->Class);
  }

  Function Describe():Array { Return ['instance of ', $this->Class]; }

  Function ToArray():Array { Return [Self::Name, $this->Class]; }
}
