<?
NameSpace WLib\UnitTest\Expect\String;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_Regex Extends \WLib\UnitTest\T_Expect
{
  Const Type ='String';
  Const Name ='Regex';
  Const Names=['Regex'];

  Var $Pattern='';

  Function __Construct(Array $Args=[])
  {
    $this->Pattern=(String)($Args['Pattern']?? '');
    If(@Preg_Match($this->Pattern, '')===False)
      Throw New \InvalidArgumentException('Invalid regexp pattern '.$this->Pattern);
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    Return New Self(['Pattern'=>$Args[0]?? '']);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    If(!Is_String($Actual))
      Return $this->_Fail($Path, $Actual, 'expected a string, got '.GetType($Actual));
    $Res=Preg_Match($this->Pattern, $Actual);
    If($Res===False)
      Return $this->_Fail($Path, $Actual, 'regexp error '.$this->Pattern);
    If($Res!==1)
      Return $this->_Fail($Path, $Actual, 'does not match regexp '.$this->Pattern);
    Return $this->_Pass();
  }

  Function Describe():Array { Return ['matches regexp ', $this->Pattern]; }

  Function ToArray():Array { Return [Self::Name, $this->Pattern]; }
}
